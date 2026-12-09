<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner decision 2026-12-09: the purchase history also lists ready-made products bought
 * through Produk > Stok (same rows as the purchase report), each linking to its stock page,
 * and Pembelian Baru offers those products directly to businesses without materials.
 */
class RiwayatPembelianProdukTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private function bengkel(): User
    {
        return $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => true, 'melakukan_produksi' => false,
            'recording_method' => 'perpetual', 'inventory_method' => 'FIFO'], 'L3');
    }

    private function produk(User $u, string $nama): Produk
    {
        return Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P-' . $nama, 'nama_produk' => $nama,
            'satuan' => 'pcs', 'asal' => 'dibeli', 'harga_jual' => 500000]);
    }

    private function beli(User $u, Produk $p, float $qty, float $harga): void
    {
        $this->sebagai($u)->post(route('umkm.produk.stok.store', $p->id), [
            'jenis' => 'beli', 'tanggal' => now()->toDateString(), 'qty' => $qty, 'harga_unit' => $harga,
        ])->assertSessionHasNoErrors();
    }

    public function test_history_lists_product_purchases_with_link_to_stock_page(): void
    {
        $this->siapkanK3();
        $u = $this->bengkel();
        $velg = $this->produk($u, 'Velg');
        $this->beli($u, $velg, 2, 450000);

        $this->sebagai($u)->get(route('umkm.pembelian.index'))->assertOk()
            ->assertSee('id="riwayat-pembelian-produk"', false)
            ->assertSee('Velg')
            ->assertSee('Rp 450.000')
            ->assertSee('Rp 900.000')
            ->assertSee(route('umkm.produk.stok', $velg->id), false)
            ->assertDontSee('Belum ada transaksi pembelian');
    }

    public function test_search_filters_product_purchases_by_name(): void
    {
        $this->siapkanK3();
        $u = $this->bengkel();
        $this->beli($u, $this->produk($u, 'Velg'), 1, 450000);
        $this->beli($u, $this->produk($u, 'Busi'), 4, 20000);

        $this->sebagai($u)->get(route('umkm.pembelian.index', ['search' => 'busi']))->assertOk()
            ->assertSee('Busi')
            ->assertDontSee('Velg');
    }

    public function test_empty_history_keeps_the_empty_message(): void
    {
        $this->siapkanK3();
        $u = $this->bengkel();

        $this->sebagai($u)->get(route('umkm.pembelian.index'))->assertOk()
            ->assertSee('Belum ada transaksi pembelian')
            ->assertDontSee('id="riwayat-pembelian-produk"', false);
    }

    public function test_new_purchase_offers_ready_made_products_to_a_service_with_stock(): void
    {
        $this->siapkanK3();
        // As set by the admin on the live system: services have no material module.
        \Illuminate\Support\Facades\DB::table('aturan_modul')->where('rumpun', 'jasa')
            ->where('modul_id', \Illuminate\Support\Facades\DB::table('modul')->where('kode', 'bahan_baku')->value('id'))
            ->update(['kondisi' => 'tidak_ditampilkan']);
        $u = $this->bengkel();
        $velg = $this->produk($u, 'Velg');

        $this->sebagai($u)->get(route('umkm.pembelian.create'))->assertOk()
            ->assertSee('id="panduan-pembelian-dagang"', false)
            ->assertSee(route('umkm.produk.stok', $velg->id), false);
    }
}

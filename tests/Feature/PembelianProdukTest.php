<?php

namespace Tests\Feature;

use App\Helpers\LaporanPembelian;
use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\StokMutasi;
use App\Models\User;
use App\Services\LabaModalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner decision 2026-12-09: one purchase form for materials and bought-ready products.
 * Product lines add product stock and post Dr 115; material lines keep Dr 114 (perpetual)
 * or 510 (periodik); the nota credits Kas. Produk > Tambah stok keeps only opening stock.
 */
class PembelianProdukTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private function usaha(bool $olah, string $metode = 'perpetual'): User
    {
        return $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => $olah,
            'recording_method' => $metode, 'inventory_method' => 'FIFO'], 'L3');
    }

    private function produk(User $u, string $nama, string $asal = 'dibeli'): Produk
    {
        return Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P-' . $nama, 'nama_produk' => $nama,
            'satuan' => 'pcs', 'asal' => $asal, 'harga_jual' => 30000]);
    }

    private function jurnal(Pembelian $p): array
    {
        return JurnalUmum::where('ref_tipe', 'pembelian')->where('ref_id', $p->id)->get()
            ->groupBy('kode_akun')->map(fn ($g) => [(float) $g->sum('debit'), (float) $g->sum('kredit')])->all();
    }

    public function test_product_lines_add_product_stock_and_post_to_finished_goods(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(false);
        $velg = $this->produk($u, 'Velg');
        $busi = $this->produk($u, 'Busi');

        $this->sebagai($u)->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(), 'supplier' => 'Toko Sumber Motor', 'nomor_nota' => 'TSM-0912',
            'produk_id' => [$velg->id, $busi->id], 'qty' => [2, 10], 'harga_beli' => [450000, 20000],
        ])->assertSessionHasNoErrors();

        $p = Pembelian::where('umkm_id', $u->umkm->id)->firstOrFail();
        $this->assertEquals(1100000, (float) $p->total);
        $this->assertEquals([$velg->id, $busi->id], $p->details()->orderBy('id')->pluck('produk_id')->all());
        $this->assertEquals(2, $velg->fresh()->stok);
        $this->assertEquals(10, StokMutasi::where('produk_id', $busi->id)->where('ref_tipe', 'pembelian')->value('qty'));
        $this->assertEquals(['115' => [1100000.0, 0.0], '111' => [0.0, 1100000.0]], $this->jurnal($p));

        $this->get(route('umkm.pembelian.index'))->assertOk()
            ->assertSee('TSM-0912')->assertSee('Rp 1.100.000');
        $baris = LaporanPembelian::baris($u->umkm->id, now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
        $this->assertEquals(['Velg (2 pcs)', 'Busi (10 pcs)'], $baris->first()->items);
    }

    public function test_mixed_nota_splits_material_and_product_debits(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(true);
        $velg = $this->produk($u, 'Velg');
        $garam = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $u->umkm->id, 'nama_bahan' => 'Garam', 'satuan' => 'kg', 'stok_awal' => 0]);

        $this->sebagai($u)->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(),
            'bahan_id' => [$garam->id, ''], 'produk_id' => ['', $velg->id], 'qty' => [3, 1], 'harga_beli' => [5000, 450000],
        ])->assertSessionHasNoErrors();

        $p = Pembelian::where('umkm_id', $u->umkm->id)->firstOrFail();
        $this->assertEquals(['114' => [15000.0, 0.0], '115' => [450000.0, 0.0], '111' => [0.0, 465000.0]], $this->jurnal($p));
        $this->assertEquals(3, (float) $garam->fresh()->stok_awal);
        $this->assertEquals(1, (float) $velg->fresh()->stok);
    }

    public function test_periodic_method_counts_purchased_products_in_cost_of_goods(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(false, 'periodik');
        $velg = $this->produk($u, 'Velg');

        $this->sebagai($u)->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(), 'produk_id' => [$velg->id], 'qty' => [2], 'harga_beli' => [450000],
        ])->assertSessionHasNoErrors();

        $p = Pembelian::where('umkm_id', $u->umkm->id)->firstOrFail();
        $this->assertEquals(['115' => [900000.0, 0.0], '111' => [0.0, 900000.0]], $this->jurnal($p));
        $laba = app(LabaModalService::class)->labaRugi($u->umkm->fresh(), now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
        $this->assertEquals(900000, $laba['pembelianProdukJadi']);
    }

    public function test_rejects_material_lines_without_material_module_and_made_products(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(false); // trading goods: no material module
        $garam = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $u->umkm->id, 'nama_bahan' => 'Garam', 'satuan' => 'kg', 'stok_awal' => 0]);
        $roti = $this->produk($u, 'Roti', 'dibuat');

        $this->sebagai($u)->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(), 'bahan_id' => [$garam->id], 'qty' => [1], 'harga_beli' => [5000],
        ])->assertSessionHasErrors('bahan_id.0');
        $this->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(), 'produk_id' => [$roti->id], 'qty' => [1], 'harga_beli' => [5000],
        ])->assertSessionHasErrors('produk_id.0');
        $this->assertSame(0, Pembelian::count());
    }

    public function test_delete_returns_product_stock_and_is_locked_after_a_sale(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(false);
        $velg = $this->produk($u, 'Velg');
        $beli = fn () => $this->post(route('umkm.pembelian.store'), [
            'tanggal' => now()->toDateString(), 'produk_id' => [$velg->id], 'qty' => [2], 'harga_beli' => [450000],
        ])->assertSessionHasNoErrors();

        $this->sebagai($u);
        $beli();
        $p = Pembelian::firstOrFail();
        $this->delete(route('umkm.pembelian.destroy', $p->id))->assertSessionHas('success');
        $this->assertEquals(0, (float) $velg->fresh()->stok);
        $this->assertSame(0, StokMutasi::where('produk_id', $velg->id)->count());
        $this->assertSame(0, JurnalUmum::where('ref_tipe', 'pembelian')->count());

        $beli();
        $p = Pembelian::firstOrFail();
        $this->travel(1)->minutes();
        StokMutasi::create(['umkm_id' => $u->umkm->id, 'produk_id' => $velg->id, 'tanggal' => now()->toDateString(),
            'jenis' => 'KELUAR', 'qty' => 1, 'harga_unit' => 450000, 'ref_tipe' => 'penjualan', 'ref_id' => 1]);
        $this->delete(route('umkm.pembelian.destroy', $p->id))->assertSessionHas('error');
        $this->assertNotNull($p->fresh());
    }

    public function test_tambah_stok_now_only_records_opening_stock(): void
    {
        $this->siapkanK3();
        $u = $this->usaha(false);
        $velg = $this->produk($u, 'Velg');

        $this->sebagai($u)->get(route('umkm.produk.stok', $velg->id))->assertOk()
            ->assertSee('id="arah-pembelian"', false)
            ->assertSee(route('umkm.pembelian.create'), false)
            ->assertDontSee('Beli produk jadi (bayar tunai)');

        $this->post(route('umkm.produk.stok.store', $velg->id), [
            'jenis' => 'beli', 'tanggal' => now()->toDateString(), 'qty' => 1, 'harga_unit' => 450000,
        ])->assertSessionHasErrors('jenis');
        $this->post(route('umkm.produk.stok.store', $velg->id), [
            'jenis' => 'stok_awal', 'tanggal' => now()->toDateString(), 'qty' => 4, 'harga_unit' => 400000,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(4, (float) $velg->fresh()->stok);
    }
}

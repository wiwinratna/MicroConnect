<?php

namespace Tests\Feature;

use App\Helpers\LaporanPembelian;
use App\Models\BahanBaku;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner decision 2026-12-08 (option B): a trading business without the material
 * module is guided to Produk > Stok instead of a purchase form it cannot use, and
 * the purchase report also lists ready-made product purchases.
 */
class PembelianDagangTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private function pedagang(): User
    {
        return $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => false], 'L1');
    }

    private function timun(User $u): Produk
    {
        return Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P1', 'nama_produk' => 'Timun',
            'satuan' => 'kg', 'asal' => 'dibeli', 'harga_jual' => 12000]);
    }

    public function test_trading_business_gets_guide_instead_of_material_form(): void
    {
        $this->siapkanK3();
        $u = $this->pedagang();
        $p = $this->timun($u);

        $this->sebagai($u)->get(route('umkm.pembelian.create'))->assertOk()
            ->assertSee('id="panduan-pembelian-dagang"', false)
            ->assertSee(route('umkm.produk.stok', $p->id), false)
            ->assertDontSee('id="form-pembelian"', false)
            ->assertDontSee(route('umkm.bahan.create'), false);
    }

    public function test_business_that_processes_materials_keeps_the_form(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => true], 'L1');

        $this->sebagai($u)->get(route('umkm.pembelian.create'))->assertOk()
            ->assertSee('id="form-pembelian"', false)
            ->assertDontSee('id="panduan-pembelian-dagang"', false);
    }

    public function test_purchase_report_lists_product_purchases_with_materials(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => true], 'L1');
        $p = $this->timun($u);
        $b = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $u->umkm->id, 'nama_bahan' => 'Garam',
            'satuan' => 'kg', 'stok_awal' => 0]);
        $hari = now()->toDateString();

        $this->sebagai($u)->post(route('umkm.produk.stok.store', $p->id), [
            'jenis' => 'beli', 'tanggal' => $hari, 'qty' => 10, 'harga_unit' => 8000,
        ])->assertSessionHasNoErrors();
        $this->post(route('umkm.pembelian.store'), [
            'tanggal' => $hari, 'bahan_id' => [$b->id], 'qty' => [2], 'harga_beli' => [5000],
        ])->assertSessionHasNoErrors();

        $baris = LaporanPembelian::baris($u->umkm->id, now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
        $this->assertCount(2, $baris);
        $this->assertEquals(90000, $baris->sum('total'));

        $this->get('/umkm/laporan?bulan=' . now()->format('Y-m'))->assertOk()
            ->assertSee('Timun (10 kg)')
            ->assertSee(LaporanPembelian::KET_PRODUK)
            ->assertSee('Garam (2 kg)')
            ->assertSeeInOrder(['Total Pembelian', 'Rp 90.000'], false);

        $this->get(route('umkm.export.laporan_pembelian', ['bulan' => now()->format('Y-m'), 'format' => 'pdf']))
            ->assertOk();
    }
}

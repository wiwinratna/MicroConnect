<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\ProdukBahan;
use App\Models\Produksi;
use App\Models\StokMutasi;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\LabaModalService;
use App\Services\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Production (owner decision 2026-11-29): materials out by recipe, finished goods in at
 * material value + other costs, sales of a producing UMKM reduce finished goods,
 * journal 115/114/111, periodic P&L counts finished goods.
 */
class ProduksiTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;
    private BahanBaku $tepung;
    private Produk $roti;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    /** Producing UMKM; 10 kg flour bought at Rp10.000/kg; bread needs 0.5 kg each. */
    private function siapkan(string $metode = 'perpetual', string $level = 'L1', bool $produksi = true): void
    {
        $this->u = $this->buatUmkm([
            'rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => $produksi,
            'recording_method' => $metode, 'inventory_method' => 'Average',
        ], $level);
        $id = $this->u->umkm->id;

        $this->tepung = BahanBaku::create(['kode_bahan' => 'BB1', 'umkm_id' => $id, 'nama_bahan' => 'Tepung', 'satuan' => 'kg', 'stok_awal' => 10]);
        StokMutasi::create(['umkm_id' => $id, 'bahan_id' => $this->tepung->id, 'tanggal' => '2026-11-01', 'jenis' => 'MASUK',
            'qty' => 10, 'harga_unit' => 10000, 'ref_tipe' => 'pembelian', 'ref_id' => 1]);

        $this->roti = Produk::create(['umkm_id' => $id, 'kode_produk' => 'PR1', 'nama_produk' => 'Roti', 'satuan' => 'pcs', 'asal' => 'dibuat', 'harga_jual' => 15000]);
        ProdukBahan::create(['produk_id' => $this->roti->id, 'bahan_id' => $this->tepung->id, 'qty' => 0.5, 'satuan' => 'kg']);
    }

    private function produksi(float $qty = 4, float $biayaLain = 2000)
    {
        return $this->sebagai($this->u)->post(route('umkm.produksi.store'), [
            'tanggal' => '2026-11-10', 'biaya_lain' => $biayaLain,
            'produk_id' => [$this->roti->id], 'qty_hasil' => [$qty],
        ]);
    }

    private function stok(string $jenis, int $id): float
    {
        return app(InventoryService::class)->getStok($this->u->umkm->id, $jenis, $id);
    }

    public function test_production_moves_materials_into_finished_goods_with_full_cost(): void
    {
        $this->siapkan();
        $this->produksi()->assertRedirect(route('umkm.produksi.index'))->assertSessionHas('success');

        $this->assertEquals(8, $this->stok('bahan', $this->tepung->id));   // 10 - 4 x 0.5
        $this->assertEquals(4, $this->stok('produk', $this->roti->id));
        $this->assertEquals(4, (float) $this->roti->fresh()->stok);

        $p = Produksi::firstOrFail();
        $this->assertEquals(20000, (float) $p->nilai_bahan);               // 2 kg x 10.000
        $this->assertEquals(2000, (float) $p->biaya_lain);
        $this->assertEquals(5500, (float) $p->details->first()->hpp_per_unit); // (20.000 + 2.000) / 4

        $jurnal = JurnalUmum::where('ref_tipe', 'produksi')->get();
        $this->assertEquals(22000, (float) $jurnal->firstWhere('kode_akun', '115')->debit);
        $this->assertEquals(20000, (float) $jurnal->firstWhere('kode_akun', '114')->kredit);
        $this->assertEquals(2000, (float) $jurnal->firstWhere('kode_akun', '111')->kredit);
        $this->assertEquals($jurnal->sum('debit'), $jurnal->sum('kredit'));
    }

    public function test_not_enough_material_is_rejected_and_nothing_is_saved(): void
    {
        $this->siapkan();
        $this->produksi(30)->assertSessionHas('error');

        $this->assertSame(0, Produksi::count());
        $this->assertEquals(10, $this->stok('bahan', $this->tepung->id));
    }

    public function test_sale_of_producing_umkm_reduces_finished_goods_and_credits_115(): void
    {
        $this->siapkan();
        $this->produksi();
        $this->sebagai($this->u);

        app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), [['produk_id' => $this->roti->id, 'qty' => 3]], '2026-11-12', 'tunai');

        $this->assertEquals(1, $this->stok('produk', $this->roti->id));
        $this->assertEquals(8, $this->stok('bahan', $this->tepung->id)); // materials untouched by the sale

        $hpp = JurnalUmum::where('ref_tipe', 'penjualan')->get();
        $this->assertEquals(16500, (float) $hpp->firstWhere('kode_akun', '501')->debit); // 3 x 5.500
        $this->assertEquals(16500, (float) $hpp->firstWhere('kode_akun', '115')->kredit);
        $this->assertNull($hpp->firstWhere('kode_akun', '114'));
    }

    public function test_sale_is_rejected_when_finished_goods_run_out(): void
    {
        $this->siapkan();
        $this->sebagai($this->u);

        $this->expectExceptionMessage('Catat produksi dulu');
        app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), [['produk_id' => $this->roti->id, 'qty' => 1]], '2026-11-12', 'tunai');
    }

    public function test_non_producing_umkm_still_uses_materials_at_sale(): void
    {
        $this->siapkan('perpetual', 'L1', false);
        $this->sebagai($this->u);

        app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), [['produk_id' => $this->roti->id, 'qty' => 2]], '2026-11-12', 'tunai');

        $this->assertEquals(9, $this->stok('bahan', $this->tepung->id));
        $this->assertEquals(0, $this->stok('produk', $this->roti->id));
    }

    public function test_cancel_restores_stock_and_is_refused_once_sold(): void
    {
        $this->siapkan();
        $this->produksi();
        $p = Produksi::firstOrFail();

        // Sold: cannot cancel.
        $this->sebagai($this->u);
        app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), [['produk_id' => $this->roti->id, 'qty' => 1]], '2026-11-12', 'tunai');
        $this->sebagai($this->u)->delete(route('umkm.produksi.destroy', $p->id))->assertSessionHas('error');
        $this->assertSame(1, Produksi::count());

        // A second, unsold production can be cancelled.
        $this->produksi(2, 0);
        $kedua = Produksi::latest('id')->first();
        $this->sebagai($this->u)->delete(route('umkm.produksi.destroy', $kedua->id))->assertSessionHas('success');
        $this->assertSame(1, Produksi::count());
        $this->assertEquals(3, $this->stok('produk', $this->roti->id));
        $this->assertEquals(8, $this->stok('bahan', $this->tepung->id));
        $this->assertSame(0, JurnalUmum::where('ref_tipe', 'produksi')->where('ref_id', $kedua->id)->count());
    }

    public function test_periodic_profit_counts_finished_goods_and_other_costs(): void
    {
        $this->siapkan('periodik');
        // Opening purchase as a periodic journal (Dr 510 Pembelian).
        JurnalUmum::create(['umkm_id' => $this->u->umkm->id, 'tanggal' => '2026-11-01', 'kode_akun' => '510',
            'nama_akun' => 'Pembelian', 'keterangan' => 'uji', 'debit' => 100000, 'kredit' => 0]);
        $this->produksi();
        $this->sebagai($this->u);
        app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), [['produk_id' => $this->roti->id, 'qty' => 3]], '2026-11-12', 'tunai');

        $lr = app(LabaModalService::class)->labaRugi($this->u->umkm->fresh(), '2026-11-01', '2026-11-30');

        // Available: 100.000 purchase + 2.000 other costs; left: 8 kg flour (80.000) + 1 bread (5.500).
        $this->assertEquals(2000, $lr['biayaProduksiLain']);
        $this->assertEquals(102000 - 85500, $lr['totalHpp']);   // 16.500 = 3 breads x 5.500
        $this->assertEquals(45000 - 16500, $lr['labaKotor']);   // sales 3 x 15.000
    }

    public function test_production_menu_and_stock_column_show_for_producing_umkm(): void
    {
        $this->siapkan();

        $this->ke($this->u, '/umkm/dashboard')->assertSee('Produksi');
        $this->ke($this->u, route('umkm.produk.index'))->assertOk()->assertSee('Stok');
        $this->ke($this->u, route('umkm.produksi.create'))->assertOk()->assertSee('Bahan yang akan terpakai')->assertSee('Roti');
    }
}

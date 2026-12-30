<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\ProdukBahan;
use App\Models\StokMutasi;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\LabaModalService;
use App\Services\PenjualanService;
use App\Services\ProduksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Product origin (owner decision 2026-11-29): one UMKM can mix goods it makes with goods
 * it buys ready to resell, plus services. Bought-ready goods get stock through the purchase
 * form (owner decision 2026-12-09) or as opening stock, and are sold from product stock.
 */
class ProdukCampurTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->u = $this->buatUmkm([
            'rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => true,
            'recording_method' => 'perpetual', 'inventory_method' => 'Average',
        ], 'L1');
    }

    private function produk(string $nama, string $asal, float $harga = 10000): Produk
    {
        return Produk::create(['umkm_id' => $this->u->umkm->id, 'kode_produk' => 'P' . uniqid(), 'nama_produk' => $nama,
            'satuan' => 'pcs', 'asal' => $asal, 'harga_jual' => $harga]);
    }

    private function tambahStok(Produk $p, string $jenis, float $qty, float $harga)
    {
        return $this->sebagai($this->u)->post(route('umkm.produk.stok.store', $p->id), [
            'jenis' => $jenis, 'tanggal' => '2026-11-05', 'qty' => $qty, 'harga_unit' => $harga, 'catatan' => 'Toko Uji',
        ]);
    }

    /** Cash purchase of a bought-ready product on the purchase form. */
    private function beliNota(Produk $p, float $qty, float $harga)
    {
        return $this->sebagai($this->u)->post(route('umkm.pembelian.store'), [
            'tanggal' => '2026-11-05', 'supplier' => 'Toko Uji', 'produk_id' => [$p->id], 'qty' => [$qty], 'harga_beli' => [$harga],
        ]);
    }

    private function jual(array $items)
    {
        $this->sebagai($this->u);
        return app(PenjualanService::class)->prosesTransaksi($this->u->umkm->fresh(), $items, '2026-11-12', 'tunai');
    }

    private function stok(Produk $p): float
    {
        return app(InventoryService::class)->getStok($this->u->umkm->id, 'produk', $p->id);
    }

    public function test_product_form_saves_origin_and_ignores_recipe_for_bought_goods(): void
    {
        $bahan = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $this->u->umkm->id, 'nama_bahan' => 'Gula', 'satuan' => 'kg', 'stok_awal' => 0]);

        $this->sebagai($this->u)->post(route('umkm.produk.store'), [
            'nama_produk' => 'Air Mineral', 'satuan_produk' => 'botol', 'harga_jual' => 4000, 'asal' => 'dibeli',
            'bahan_id' => [$bahan->id], 'qty' => [1],
        ])->assertRedirect(route('umkm.produk.index'));

        $p = Produk::where('nama_produk', 'Air Mineral')->firstOrFail();
        $this->assertSame('dibeli', $p->asal);
        $this->assertSame(0, $p->komposisi()->count());
    }

    public function test_made_goods_need_a_recipe(): void
    {
        $this->sebagai($this->u)->post(route('umkm.produk.store'), [
            'nama_produk' => 'Kue', 'satuan_produk' => 'pcs', 'harga_jual' => 5000, 'asal' => 'dibuat',
        ])->assertSessionHasErrors('asal');

        $this->assertSame(0, Produk::count());
    }

    public function test_cash_purchase_of_finished_goods_adds_stock_and_journal(): void
    {
        $p = $this->produk('Air Mineral', 'dibeli');

        $this->beliNota($p, 24, 2500)->assertRedirect(route('umkm.pembelian.index'))->assertSessionHas('success');

        $this->assertEquals(24, $this->stok($p));
        $this->assertEquals(24, (float) $p->fresh()->stok);
        $j = JurnalUmum::where('ref_tipe', 'pembelian')->get();
        $this->assertEquals(60000, (float) $j->firstWhere('kode_akun', '115')->debit);
        $this->assertEquals(60000, (float) $j->firstWhere('kode_akun', '111')->kredit);
    }

    public function test_opening_stock_is_credited_to_owner_equity(): void
    {
        $p = $this->produk('Air Mineral', 'dibeli');
        $this->tambahStok($p, 'stok_awal', 10, 2000)->assertSessionHas('success');

        $j = JurnalUmum::where('ref_tipe', 'stok_awal_produk')->get();
        $this->assertEquals(20000, (float) $j->firstWhere('kode_akun', '311')->kredit);
        $this->assertNull($j->firstWhere('kode_akun', '111'));
    }

    public function test_made_goods_cannot_be_bought_directly_but_can_get_opening_stock(): void
    {
        $bahan = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $this->u->umkm->id, 'nama_bahan' => 'Tepung', 'satuan' => 'kg', 'stok_awal' => 0]);
        $roti = $this->produk('Roti', 'dibuat');
        ProdukBahan::create(['produk_id' => $roti->id, 'bahan_id' => $bahan->id, 'qty' => 0.5, 'satuan' => 'kg']);

        $this->beliNota($roti, 5, 3000)->assertSessionHasErrors('produk_id.0');
        $this->tambahStok($roti, 'stok_awal', 5, 3000)->assertSessionHas('success');
        $this->assertEquals(5, $this->stok($roti));
    }

    public function test_mixed_sale_takes_made_and_bought_goods_from_stock_and_services_freely(): void
    {
        $id = $this->u->umkm->id;
        $bahan = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $id, 'nama_bahan' => 'Tepung', 'satuan' => 'kg', 'stok_awal' => 5]);
        StokMutasi::create(['umkm_id' => $id, 'bahan_id' => $bahan->id, 'tanggal' => '2026-11-01', 'jenis' => 'MASUK',
            'qty' => 5, 'harga_unit' => 10000, 'ref_tipe' => 'pembelian', 'ref_id' => 1]);
        $roti = $this->produk('Roti', 'dibuat', 15000);
        ProdukBahan::create(['produk_id' => $roti->id, 'bahan_id' => $bahan->id, 'qty' => 0.5, 'satuan' => 'kg']);
        $air = $this->produk('Air Mineral', 'dibeli', 4000);
        $antar = $this->produk('Ongkos Antar', 'layanan', 5000);

        $this->sebagai($this->u);
        app(ProduksiService::class)->catat($this->u->umkm->fresh(), '2026-11-10', [['produk_id' => $roti->id, 'qty' => 4]]);
        $this->beliNota($air, 10, 2500);

        $this->jual([['produk_id' => $roti->id, 'qty' => 2], ['produk_id' => $air->id, 'qty' => 3], ['produk_id' => $antar->id, 'qty' => 1]]);

        $this->assertEquals(2, $this->stok($roti));
        $this->assertEquals(7, $this->stok($air));
        $hpp = JurnalUmum::where('ref_tipe', 'penjualan')->get();
        $this->assertEquals(10000 + 7500, (float) $hpp->firstWhere('kode_akun', '501')->debit); // 2 x 5.000 + 3 x 2.500
        $this->assertEquals(17500, (float) $hpp->firstWhere('kode_akun', '115')->kredit);
    }

    public function test_sale_of_bought_goods_without_stock_asks_to_add_stock(): void
    {
        $air = $this->produk('Air Mineral', 'dibeli');

        $this->expectExceptionMessage('Catat pembeliannya dulu');
        $this->jual([['produk_id' => $air->id, 'qty' => 1]]);
    }

    public function test_service_needs_no_stock_even_for_non_producing_umkm(): void
    {
        $this->u->umkm->update(['melakukan_produksi' => false]);
        $antar = $this->produk('Ongkos Antar', 'layanan', 5000);

        $this->jual([['produk_id' => $antar->id, 'qty' => 2]]);

        $this->assertSame(0, StokMutasi::where('produk_id', $antar->id)->count());
    }

    public function test_cancel_addition_and_refuse_once_sold(): void
    {
        $air = $this->produk('Air Mineral', 'dibeli');
        $this->tambahStok($air, 'stok_awal', 5, 2500);
        $m = StokMutasi::where('ref_tipe', 'stok_awal_produk')->firstOrFail();

        $this->jual([['produk_id' => $air->id, 'qty' => 1]]);
        $this->sebagai($this->u)->delete(route('umkm.produk.stok.destroy', [$air->id, $m->id]))->assertSessionHas('error');

        $this->tambahStok($air, 'stok_awal', 3, 2500);
        $kedua = StokMutasi::where('ref_tipe', 'stok_awal_produk')->latest('id')->first();
        $this->sebagai($this->u)->delete(route('umkm.produk.stok.destroy', [$air->id, $kedua->id]))->assertSessionHas('success');
        $this->assertEquals(4, $this->stok($air));
        $this->assertSame(0, JurnalUmum::where('ref_tipe', 'stok_awal_produk')->where('ref_id', $kedua->id)->count());
    }

    public function test_origin_cannot_change_while_stock_remains(): void
    {
        $air = $this->produk('Air Mineral', 'dibeli');
        $this->beliNota($air, 5, 2500);

        $this->sebagai($this->u)->put(route('umkm.produk.update', $air->id), [
            'nama_produk' => 'Air Mineral', 'asal' => 'layanan', 'harga_jual' => 4000,
        ])->assertSessionHasErrors('asal');
        $this->assertSame('dibeli', $air->fresh()->asal);
    }

    public function test_periodic_profit_counts_bought_goods(): void
    {
        $this->u->umkm->update(['recording_method' => 'periodik']);
        $air = $this->produk('Air Mineral', 'dibeli', 4000);
        $this->beliNota($air, 10, 2500);
        $this->jual([['produk_id' => $air->id, 'qty' => 4]]);

        $lr = app(LabaModalService::class)->labaRugi($this->u->umkm->fresh(), '2026-11-01', '2026-11-30');

        $this->assertEquals(25000, $lr['pembelianProdukJadi']);
        $this->assertEquals(10000, $lr['totalHpp']);         // 25.000 bought - 15.000 left (6 x 2.500)
        $this->assertEquals(16000 - 10000, $lr['labaKotor']); // sales 4 x 4.000
    }

    public function test_stock_page_and_product_list(): void
    {
        $air = $this->produk('Air Mineral', 'dibeli');

        $this->ke($this->u, route('umkm.produk.index'))->assertOk()->assertSee('Dibeli jadi')->assertSee(route('umkm.produk.stok', $air->id), false);
        $this->ke($this->u, route('umkm.produk.stok', $air->id))->assertOk()->assertSee('Stok awal (sudah ada sebelum memakai MINNECT)')->assertSee('Riwayat stok');
        $this->ke($this->u, route('umkm.produk.create'))->assertOk()->assertSee('Asal produk')->assertSee('Dibeli jadi, lalu dijual lagi');
    }
}

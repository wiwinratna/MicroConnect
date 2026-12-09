<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\Produk;
use App\Models\User;
use App\Services\KartuStokService;
use App\Services\ProdukStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Stock cards for products as well as materials, one card per item (owner decision
 * 2026-12-09, PSAK 14 practice). Display and export only; journals are unchanged.
 */
class KartuStokProdukTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;
    private Produk $beras;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->u = $this->buatUmkm([
            'rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => false,
            'recording_method' => 'perpetual', 'inventory_method' => 'FIFO',
        ], 'L3');
        $this->beras = $this->produk($this->u, 'Beras 5 kg', 'dibeli');

        $stok = app(ProdukStokService::class);
        $stok->tambah($this->u->umkm, $this->beras, 'stok_awal', '2026-10-05', 10, 70000);
        $stok->tambah($this->u->umkm, $this->beras, 'beli', '2026-11-03', 5, 72000);
    }

    private function produk(User $u, string $nama, string $asal): Produk
    {
        return Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P' . uniqid(), 'nama_produk' => $nama,
            'satuan' => 'karung', 'asal' => $asal, 'harga_jual' => 78000]);
    }

    public function test_business_without_materials_opens_on_products(): void
    {
        $this->sebagai($this->u)->get(route('umkm.laporan.kartu_stok'))->assertOk()
            ->assertSee('Kartu Stok</strong> Produk', false)
            ->assertSee('name="produk_id"', false)
            ->assertSee('Beras 5 kg (karung)');
    }

    public function test_product_card_shows_opening_balance_and_month_movements(): void
    {
        $kartu = app(KartuStokService::class)->bulan($this->u->umkm,
            app(KartuStokService::class)->item($this->u->umkm, 'produk', $this->beras->id), '2026-11');

        $this->assertEquals(10, $kartu['saldoAwalQty']);
        $this->assertEquals(700000, $kartu['saldoAwalNilai']);
        $this->assertCount(1, $kartu['ledger']);
        $this->assertEquals(15, end($kartu['ledger'])['saldo_qty']);

        $this->sebagai($this->u)->get(route('umkm.laporan.kartu_stok', ['produk_id' => $this->beras->id, 'bulan' => '2026-11']))
            ->assertOk()->assertSee('Beras 5 kg')->assertSee('Produk | Satuan: karung');
    }

    public function test_service_products_and_other_businesses_have_no_card(): void
    {
        $jasa = $this->produk($this->u, 'Ongkos Antar', 'layanan');
        $lain = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => false], 'L3');
        $asing = $this->produk($lain, 'Beras Orang Lain', 'dibeli');

        $daftar = app(KartuStokService::class)->daftar($this->u->umkm);
        $this->assertSame(['Beras 5 kg'], $daftar['produk']->pluck('nama_produk')->all());
        $this->assertNull(app(KartuStokService::class)->item($this->u->umkm, 'produk', $asing->id));

        $this->sebagai($this->u)->get(route('umkm.laporan.kartu_stok'))->assertDontSee($jasa->nama_produk);
        $this->sebagai($this->u)->get(route('umkm.export.kartu_stok', ['produk_id' => $asing->id, 'bulan' => '2026-11']))
            ->assertNotFound();
    }

    public function test_materials_and_products_can_be_switched_and_material_cards_still_work(): void
    {
        $gula = BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $this->u->umkm->id, 'nama_bahan' => 'Gula Curah',
            'satuan' => 'kg', 'stok_awal' => 0]);

        $this->sebagai($this->u)->get(route('umkm.laporan.kartu_stok'))->assertOk()
            ->assertSee('Kartu Stok</strong> Bahan Baku', false)
            ->assertSee('aria-label="Jenis barang"', false);

        $this->sebagai($this->u)->get(route('umkm.laporan.kartu_stok', ['bahan_id' => $gula->id, 'bulan' => '2026-11']))
            ->assertOk()->assertSee('Gula Curah')->assertSee('Bahan baku | Satuan: kg');
    }

    public function test_report_page_hides_stock_reports_for_services_without_stock(): void
    {
        $jasa = fn (bool $stok) => $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => $stok,
            'melakukan_produksi' => false], 'L3');

        $this->sebagai($jasa(false))->get(route('umkm.laporan.index'))->assertOk()
            ->assertSee('Ringkasan Kas')
            ->assertDontSee('Rekap Mutasi Stok')
            ->assertDontSee('Kartu Stok &rarr;', false)
            ->assertDontSee('id="tab-stok"', false);

        $this->sebagai($jasa(true))->get(route('umkm.laporan.index'))->assertOk()
            ->assertSee('Rekap Mutasi Stok')
            ->assertSee('Kartu Stok &rarr;', false);
    }

    public function test_exports_cover_product_cards_and_the_stock_recap(): void
    {
        $this->sebagai($this->u)->get(route('umkm.export.kartu_stok', ['produk_id' => $this->beras->id, 'bulan' => '2026-11', 'format' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->sebagai($this->u)->get(route('umkm.export.kartu_stok', ['produk_id' => $this->beras->id, 'bulan' => '2026-11', 'format' => 'excel']))
            ->assertOk();

        $rekap = app(KartuStokService::class)->rekap($this->u->umkm, '2026-11-01', '2026-11-30');
        $this->assertSame([['Produk', 'Beras 5 kg', 5.0, 360000.0]],
            $rekap->map(fn ($r) => [$r['jenis'], $r['nama'], (float) $r['masuk'], (float) $r['nilai_masuk']])->all());

        $this->sebagai($this->u)->get(route('umkm.export.rekap_stok', ['bulan' => '2026-11', 'format' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->sebagai($this->u)->get(route('umkm.laporan.index', ['bulan' => '2026-11']))
            ->assertOk()->assertSee('Mutasi Stok Persediaan')->assertSee('Beras 5 kg');
    }
}

<?php

namespace Tests\Feature;

use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\User;
use App\Services\LabaModalService;
use App\Services\PenjualanService;
use App\Services\ProdukStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Admin dashboard profit (2026-12-15): same figure as the UMKM's income statement, so the cost of
 * goods counts for the periodic method too (it used to show a 93% margin for a wholesaler).
 *
 * Buy 10 x 10.000, sell 4 x 15.000, electricity 5.000.
 * Sales 60.000 - cost of goods 40.000 - expense 5.000 = profit 15.000, margin 25%.
 */
class LabaDashboardAdminTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->siapkanK3();
    }

    private function pedagang(string $metode, string $nama): User
    {
        $u = $this->buatUmkm(['nama_usaha' => $nama, 'rumpun' => 'barang', 'memiliki_persediaan' => true,
            'melakukan_produksi' => false, 'recording_method' => $metode, 'inventory_method' => 'Average'], 'L2');
        $u->umkm->seedDefaultCoa();

        $produk = Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P' . $u->id, 'nama_produk' => 'Beras',
            'satuan' => 'karung', 'asal' => 'dibeli', 'harga_jual' => 15000]);
        app(ProdukStokService::class)->tambah($u->umkm, $produk, 'beli', '2026-12-02', 10, 10000);
        app(PenjualanService::class)->prosesTransaksi($u->umkm, [['produk_id' => $produk->id, 'qty' => 4]], '2026-12-05', 'tunai');

        foreach ([['610', 5000, 0], ['111', 0, 5000]] as [$kode, $debit, $kredit]) {
            JurnalUmum::create(['umkm_id' => $u->umkm->id, 'tanggal' => '2026-12-06', 'kode_akun' => $kode, 'nama_akun' => "Akun {$kode}",
                'keterangan' => 'Listrik', 'debit' => $debit, 'kredit' => $kredit, 'ref_tipe' => 'manual']);
        }

        return $u;
    }

    private function baris(User $u, string $bulan = '2026-12'): object
    {
        return $this->sebagai($this->buatAdminK3())
            ->get(route('admin.dashboard', ['start_month' => $bulan, 'end_month' => $bulan]))->assertOk()
            ->viewData('allUmkm')->getCollection()->firstWhere('id', $u->umkm->id);
    }

    public function test_periodic_profit_counts_the_cost_of_goods(): void
    {
        $u = $this->pedagang('periodik', 'Grosir Periodik');
        $baris = $this->baris($u);

        $this->assertEqualsWithDelta(60000, $baris->omzet, 0.01);
        $this->assertEqualsWithDelta(15000, $baris->laba_bersih, 0.01);
        $this->assertEqualsWithDelta(25.0, $baris->margin, 0.01);
        $this->assertEqualsWithDelta(
            app(LabaModalService::class)->labaRugi($u->umkm, '2026-12-01', '2026-12-31')['labaBersih'], $baris->laba_bersih, 0.01
        );
    }

    public function test_perpetual_profit_stays_the_same(): void
    {
        $baris = $this->baris($this->pedagang('perpetual', 'Grosir Perpetual'));

        $this->assertEqualsWithDelta(15000, $baris->laba_bersih, 0.01);
        $this->assertEqualsWithDelta(25.0, $baris->margin, 0.01);
    }

    public function test_month_without_journals_has_no_profit_or_margin(): void
    {
        $baris = $this->baris($this->pedagang('periodik', 'Grosir Periodik'), '2026-10');

        $this->assertEqualsWithDelta(0, $baris->laba_bersih, 0.01);
        $this->assertNull($baris->margin);
        $this->assertSame('Tidak Aktif', $baris->status_kesehatan);
    }
}

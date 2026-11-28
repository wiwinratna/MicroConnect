<?php

namespace Tests\Feature;

use App\Models\JurnalUmum;
use App\Models\Penjualan;
use App\Services\DashboardUmkmService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Modern UMKM dashboard (owner request 2026-11-29): greeting, income / money out /
 * sales count with trend, level card, activity chart and important information.
 */
class DashboardModernTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function jual(int $umkmId, string $tanggal, float $total): void
    {
        Penjualan::forceCreate([
            'umkm_id' => $umkmId, 'kode_penjualan' => 'PJ-' . uniqid(), 'tanggal' => $tanggal, 'total' => $total,
        ]);
    }

    private function kasKeluar(int $umkmId, string $tanggal, float $nominal): void
    {
        JurnalUmum::create([
            'umkm_id' => $umkmId, 'tanggal' => $tanggal, 'kode_akun' => '111', 'nama_akun' => 'Kas',
            'keterangan' => 'uji', 'debit' => 0, 'kredit' => $nominal,
        ]);
    }

    private function kasMasuk(int $umkmId, string $tanggal, float $nominal): void
    {
        JurnalUmum::create([
            'umkm_id' => $umkmId, 'tanggal' => $tanggal, 'kode_akun' => '111', 'nama_akun' => 'Kas',
            'keterangan' => 'uji', 'debit' => $nominal, 'kredit' => 0,
        ]);
    }

    public function test_summary_shows_money_in_out_profit_and_cash(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');
        $id = $u->umkm->id;

        $this->kasMasuk($id, '2026-11-18', 100000);   // previous range: 15-21 Nov
        $this->kasMasuk($id, '2026-11-25', 150000);   // this range: 22-28 Nov
        $this->kasKeluar($id, '2026-11-24', 40000);
        $this->jual($id, '2026-11-25', 150000);

        $hasil = app(DashboardUmkmService::class)->ringkasan(
            $u->umkm, Carbon::parse('2026-11-22')->startOfDay(), Carbon::parse('2026-11-28')->endOfDay()
        );

        $this->assertSame(150000.0, $hasil['pemasukan']);
        $this->assertSame(50.0, $hasil['trenPemasukan']);
        $this->assertSame(40000.0, $hasil['pengeluaran']);
        $this->assertNull($hasil['trenPengeluaran']); // nothing to compare with
        $this->assertSame(1, $hasil['transaksi']);
        $this->assertSame(210000.0, $hasil['sisaKas']); // 100.000 + 150.000 - 40.000
        $this->assertIsFloat($hasil['laba']);           // same calculation as the Laba Rugi report
    }

    public function test_profit_matches_the_profit_and_loss_service(): void
    {
        $u = $this->buatUmkm([], 'L2');
        JurnalUmum::create(['umkm_id' => $u->umkm->id, 'tanggal' => '2026-11-25', 'kode_akun' => '411',
            'nama_akun' => 'Pendapatan', 'keterangan' => 'uji', 'debit' => 0, 'kredit' => 300000]);
        JurnalUmum::create(['umkm_id' => $u->umkm->id, 'tanggal' => '2026-11-25', 'kode_akun' => '601',
            'nama_akun' => 'Beban', 'keterangan' => 'uji', 'debit' => 80000, 'kredit' => 0]);

        $mulai = Carbon::parse('2026-11-22')->startOfDay();
        $akhir = Carbon::parse('2026-11-28')->endOfDay();
        $hasil = app(DashboardUmkmService::class)->ringkasan($u->umkm, $mulai, $akhir);
        $laporan = app(\App\Services\LabaModalService::class)->labaRugi($u->umkm, '2026-11-22', '2026-11-28');

        $this->assertEquals($laporan['labaBersih'], $hasil['laba']);
    }

    public function test_money_in_and_out_per_day_follow_the_date_labels(): void
    {
        $u = $this->buatUmkm([], 'L2');
        $this->kasKeluar($u->umkm->id, '2026-11-24', 40000);
        $this->kasMasuk($u->umkm->id, '2026-11-22', 10000);

        $harian = app(DashboardUmkmService::class)->harian(
            $u->umkm, Carbon::parse('2026-11-22')->startOfDay(), Carbon::parse('2026-11-28')->endOfDay()
        );

        $this->assertSame([0.0, 0.0, 40000.0, 0.0, 0.0, 0.0, 0.0], $harian['keluar']);
        $this->assertSame([10000.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $harian['masuk']);
    }

    public function test_dashboard_shows_key_figures_chart_and_information(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard')->assertOk()
            ->assertSee('Selamat datang, Pemilik!')
            ->assertSee('Pemasukan')->assertSee('Pengeluaran')->assertSee('Laba (untung)')->assertSee('Sisa kas')
            ->assertSee('Belum ada transaksi pada periode ini')
            ->assertSee('Level 2')->assertSee('Berkembang')
            ->assertSee('Ringkasan Aktivitas')->assertSee('id="chartAktivitas"', false)
            ->assertSee('Informasi Penting')
            ->assertSee('Lengkapi Profil UMKM'); // new UMKM has not saved the profile yet
    }

    public function test_information_falls_back_to_a_tip(): void
    {
        $u = $this->buatUmkm(['profil_dikonfirmasi_pada' => now()], 'L2');
        $this->levelKode('L2')->update(['iuran_bulanan' => 0]); // no dues reminder

        $info = app(DashboardUmkmService::class)->informasi($u->umkm->fresh(), null, 0);

        $this->assertCount(1, $info);
        $this->assertSame('Tips hari ini', $info[0]['judul']);
    }
}

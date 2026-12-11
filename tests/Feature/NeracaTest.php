<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Balance sheet (FR-40) with numbers worked out by hand; same data as LabaModalTest.
 *
 * Kas 111 on 30 Nov: Oct +1.000.000 +500.000 -100.000 -50.000 = 1.350.000;
 *                    Nov +200.000 -100.000 -20.000 +600.000 -80.000 -40.000 = +560.000 -> 1.910.000.
 * Periodic stock on 30 Nov: 14 kg x 5.000 = 70.000 (journal 114 holds 50.000, not used).
 * Assets 1.980.000 = equity 1.980.000 (capital 1.170.000 + retained profit 350.000 + 460.000).
 */
class NeracaTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-26 10:00:00');
        $this->siapkanK3();
        $this->user = $this->buatUmkm(['recording_method' => 'periodik', 'inventory_method' => 'Average'], 'L3');
        $this->isiData();
    }

    private function transaksi(string $tanggal, string $debit, string $kredit, float $nilai): void
    {
        foreach ([[$debit, $nilai, 0], [$kredit, 0, $nilai]] as [$kode, $d, $k]) {
            JurnalUmum::create([
                'umkm_id' => $this->user->umkm->id, 'tanggal' => $tanggal, 'kode_akun' => $kode,
                'nama_akun' => "Akun {$kode}", 'keterangan' => 'uji', 'debit' => $d, 'kredit' => $k,
                'ref_tipe' => 'manual', 'ref_id' => null,
            ]);
        }
    }

    private function isiData(): void
    {
        $this->transaksi('2026-10-01', '111', '311', 1000000);
        $this->transaksi('2026-10-10', '111', '400', 500000);
        $this->transaksi('2026-10-20', '503', '111', 100000);
        $this->transaksi('2026-10-21', '612', '111', 50000);

        $umkmId = $this->user->umkm->id;
        $bahan = BahanBaku::create([
            'kode_bahan' => 'BB00001', 'umkm_id' => $umkmId, 'nama_bahan' => 'Tepung', 'satuan' => 'kg', 'stok_awal' => 0,
        ]);
        foreach ([['2026-11-01', 'MASUK', 10, 'saldo_awal'], ['2026-11-03', 'MASUK', 20, 'pembelian'], ['2026-11-10', 'KELUAR', 16, 'penjualan']] as [$tgl, $jenis, $qty, $tipe]) {
            StokMutasi::create([
                'umkm_id' => $umkmId, 'bahan_id' => $bahan->id, 'tanggal' => $tgl, 'jenis' => $jenis,
                'qty' => $qty, 'harga_unit' => 5000, 'ref_tipe' => $tipe, 'ref_id' => $bahan->id,
            ]);
        }

        $this->transaksi('2026-11-01', '114', '311', 50000);
        $this->transaksi('2026-11-02', '111', '311', 200000);
        $this->transaksi('2026-11-03', '510', '111', 100000);
        $this->transaksi('2026-11-05', '502', '111', 20000);
        $this->transaksi('2026-11-10', '111', '400', 600000);
        $this->transaksi('2026-11-15', '312', '111', 80000);
        $this->transaksi('2026-11-25', '505', '111', 40000);
    }

    private function neraca(string $bulan = '2026-11'): array
    {
        return $this->sebagai($this->user)->get('/umkm/laporan?bulan=' . $bulan)->assertOk()->viewData('neraca');
    }

    private function saldo(array $baris, string $kode): ?float
    {
        $a = collect($baris)->firstWhere('kode', $kode);

        return $a ? (float) $a['saldo'] : null;
    }

    public function test_periodic_balance_sheet_balances_with_stock_from_ledger(): void
    {
        $n = $this->neraca();

        $this->assertEqualsWithDelta(1910000, $this->saldo($n['asetLancar'], '111'), 0.01);
        $this->assertEqualsWithDelta(70000, $this->saldo($n['asetLancar'], '114'), 0.01);
        $this->assertNull($this->saldo($n['asetLancar'], '115'), 'zero balances are hidden');
        $this->assertEqualsWithDelta(1980000, $n['totalAset'], 0.01);
        $this->assertEqualsWithDelta(0, $n['totalUtang'], 0.01);
        $this->assertEqualsWithDelta(1170000, $n['modalPemilik'], 0.01);
        $this->assertEqualsWithDelta(810000, $n['labaDitahan'], 0.01);
        $this->assertEqualsWithDelta(1980000, $n['totalModal'], 0.01);
        $this->assertTrue($n['seimbang']);
    }

    public function test_equity_matches_closing_equity_of_the_equity_report(): void
    {
        $respons = $this->sebagai($this->user)->get('/umkm/laporan?bulan=2026-11')->assertOk();

        $this->assertEqualsWithDelta((float) $respons->viewData('modalAkhir'), $respons->viewData('neraca')['totalModal'], 0.01);
    }

    public function test_earlier_month_only_counts_transactions_up_to_its_last_day(): void
    {
        $n = $this->neraca('2026-10');

        $this->assertEqualsWithDelta(1350000, $n['totalAset'], 0.01);
        $this->assertEqualsWithDelta(1350000, $n['totalModal'], 0.01);
        $this->assertTrue($n['seimbang']);
    }

    public function test_liabilities_and_perpetual_method_still_balance(): void
    {
        $this->user->umkm->update(['recording_method' => 'perpetual']);
        $this->transaksi('2026-11-20', '501', '114', 90000);
        $this->transaksi('2026-11-21', '111', '211', 300000);

        $n = $this->neraca();

        // Perpetual reads 114 from the journal: 50.000 - 90.000.
        $this->assertEqualsWithDelta(-40000, $this->saldo($n['asetLancar'], '114'), 0.01);
        $this->assertEqualsWithDelta(300000, $this->saldo($n['utangPendek'], '211'), 0.01);
        $this->assertEqualsWithDelta(300000, $n['totalUtang'], 0.01);
        $this->assertEqualsWithDelta(2170000, $n['totalAset'], 0.01);
        $this->assertEqualsWithDelta(2170000, $n['totalUtangModal'], 0.01);
        $this->assertTrue($n['seimbang']);
    }

    public function test_unbalanced_journal_shows_a_warning(): void
    {
        JurnalUmum::create([
            'umkm_id' => $this->user->umkm->id, 'tanggal' => '2026-11-20', 'kode_akun' => '111',
            'nama_akun' => 'Kas', 'keterangan' => 'salah ketik', 'debit' => 5000, 'kredit' => 0,
            'ref_tipe' => 'manual', 'ref_id' => null,
        ]);

        $this->sebagai($this->user)->get('/umkm/laporan?bulan=2026-11')->assertOk()
            ->assertSee('Neraca belum seimbang');
        $this->assertFalse($this->neraca()['seimbang']);
    }

    public function test_level_three_sees_tab_and_pdf_level_two_does_not(): void
    {
        $this->sebagai($this->user)->get('/umkm/laporan?bulan=2026-11')->assertOk()
            ->assertSee('Laporan Posisi Keuangan (Neraca)')->assertDontSee('Neraca belum seimbang');
        $this->sebagai($this->user)->get(route('umkm.export.neraca', ['bulan' => '2026-11', 'format' => 'pdf']))->assertOk();

        $l2 = $this->buatUmkm(['recording_method' => 'periodik'], 'L2');
        $respons = $this->sebagai($l2)->get('/umkm/laporan?bulan=2026-11')->assertOk();
        $respons->assertDontSee('tab-neraca');
        $this->assertNull($respons->viewData('neraca'));
        $this->sebagai($l2)->get(route('umkm.export.neraca', ['bulan' => '2026-11', 'format' => 'pdf']))->assertRedirect();
    }
}

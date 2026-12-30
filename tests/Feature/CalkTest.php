<?php

namespace Tests\Feature;

use App\Models\CatatanLaporan;
use App\Models\JurnalUmum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/** Notes to the financial statements for Level 3 (FR-41). */
class CalkTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-26 10:00:00');
        $this->siapkanK3();
        $this->user = $this->buatUmkm([
            'nama_usaha' => 'Bolu Uji', 'rumpun' => 'jasa', 'memiliki_persediaan' => 0, 'melakukan_produksi' => 0,
        ], 'L3');

        // Oct 1.000.000 capital; Nov 600.000 sales on credit, 150.000 rent, 200.000 debt.
        $this->transaksi('2026-10-01', '111', '311', 1000000);
        $this->transaksi('2026-11-05', '113', '400', 600000);
        $this->transaksi('2026-11-10', '612', '111', 150000);
        $this->transaksi('2026-11-12', '111', '211', 200000);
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

    private function halaman(string $bulan = '2026-11')
    {
        return $this->ke($this->user, "/umkm/laporan?bulan={$bulan}")->assertOk();
    }

    private function simpan(?string $isi, string $bulan = '2026-11', ?User $user = null)
    {
        return $this->sebagai($user ?? $this->user)->put(route('umkm.laporan.calk'), compact('bulan', 'isi'));
    }

    public function test_details_equal_balance_sheet_and_profit_and_loss(): void
    {
        $respons = $this->halaman();
        $total = collect($respons->viewData('calk')['rincian'])->pluck('total', 'judul');

        $this->assertEquals([
            'Aset' => 1650000.0, 'Utang' => 200000.0, 'Modal' => 1450000.0,
            'Pendapatan' => 600000.0, 'Harga Pokok Penjualan' => 0.0, 'Beban' => 150000.0,
        ], $total->all());
        $this->assertEquals($respons->viewData('neraca')['totalAset'], $total['Aset']);
        $this->assertEquals($respons->viewData('labaBersih'), $total['Pendapatan'] - $total['Harga Pokok Penjualan'] - $total['Beban']);

        foreach ($respons->viewData('calk')['rincian'] as $k) {
            if ($k['baris']) {
                $this->assertEqualsWithDelta($k['total'], array_sum(array_column($k['baris'], 'saldo')), 0.01, $k['judul']);
            }
        }
    }

    public function test_general_data_and_policies_follow_the_business(): void
    {
        $respons = $this->halaman()->assertSee('Catatan atas Laporan Keuangan (CaLK)')
            ->assertSee('mengacu pada SAK EMKM')->assertDontSee('sesuai dengan SAK EMKM');
        $calk = $respons->viewData('calk');
        $this->assertSame('Bolu Uji', $calk['umum']['Nama Usaha']);
        $this->assertArrayNotHasKey('NIB', $calk['umum']);
        $this->assertArrayNotHasKey('Persediaan', $calk['kebijakan']);
        $this->assertStringContainsString('Belum ada aset tetap', $calk['kebijakan']['Aset Tetap']);

        $this->user->umkm->update(['rumpun' => 'barang', 'recording_method' => 'perpetual', 'inventory_method' => 'FIFO']);
        $this->transaksi('2026-11-20', '121', '111', 100000);
        $kebijakan = $this->halaman()->viewData('calk')['kebijakan'];
        $this->assertSame('Dicatat secara perpetual dan dinilai dengan metode masuk pertama keluar pertama (FIFO).', $kebijakan['Persediaan']);
        $this->assertSame('Penyusutan tidak dihitung otomatis.', $kebijakan['Aset Tetap']);
    }

    public function test_own_note_is_kept_per_month_and_can_be_removed(): void
    {
        $this->simpan('Oven belum dicatat.')->assertSessionHasNoErrors()
            ->assertRedirect(route('umkm.laporan.index', ['bulan' => '2026-11']) . '#tab-calk');
        $this->halaman()->assertSee('Oven belum dicatat.');
        $this->halaman('2026-10')->assertDontSee('Oven belum dicatat.');

        $this->simpan('Oven <b>baru</b>');
        $this->assertSame(1, CatatanLaporan::count());
        $this->halaman()->assertSee('Oven <b>baru</b>')->assertDontSee('Oven <b>baru</b>', false);

        $this->simpan('  ');
        $this->assertSame(0, CatatanLaporan::count());
    }

    public function test_invalid_note_is_refused(): void
    {
        $this->simpan(str_repeat('a', 2001))->assertSessionHasErrors('isi');
        $this->simpan('Uji', '2026-13')->assertSessionHasErrors('bulan');
        $this->assertSame(0, CatatanLaporan::count());
    }

    public function test_only_level_three_has_the_notes(): void
    {
        $this->ke($this->user, route('umkm.export.calk', ['bulan' => '2026-11']))->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $l2 = $this->buatUmkm([], 'L2');
        $this->ke($l2, '/umkm/laporan')->assertOk()->assertDontSee('tab-calk');
        $this->ke($l2, route('umkm.export.calk'))->assertRedirect(route('umkm.dashboard'));
        $this->simpan('Coba', '2026-11', $l2)->assertRedirect(route('umkm.dashboard'));
        $this->assertSame(0, CatatanLaporan::count());
    }

    public function test_admin_reads_the_note_without_a_form(): void
    {
        $this->simpan('Catatan untuk KADIN.');

        $this->sebagai($this->buatAdminK3())->get(route('admin.umkm.laporan', $this->user->umkm->id) . '?bulan=2026-11')->assertOk()
            ->assertSee('Catatan untuk KADIN.')->assertDontSee('Simpan Catatan');
    }
}

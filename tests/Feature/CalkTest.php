<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\CatatanLaporan;
use App\Models\JurnalUmum;
use App\Models\Pelanggan;
use App\Models\Piutang;
use App\Models\StokMutasi;
use App\Models\User;
use App\Services\LabaModalService;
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
        $pos = $respons->viewData('calk')['pos'];
        $total = collect($pos)->pluck('total', 'judul');

        // Services without stock have no Persediaan or HPP note.
        $this->assertEquals([
            'Kas' => 1050000.0, 'Piutang Usaha' => 600000.0, 'Utang' => 200000.0, 'Modal' => 1450000.0,
            'Pendapatan' => 600000.0, 'Beban' => 150000.0,
        ], $total->all());
        $this->assertSame([3, 4, 5, 6, 7, 8], array_values(array_column($pos, 'nomor')));
        $this->assertEquals($respons->viewData('neraca')['totalAset'], $total['Kas'] + $total['Piutang Usaha']);
        $this->assertEquals($respons->viewData('labaBersih'), $total['Pendapatan'] - $total['Beban']);
        $this->assertSesuaiTotal($pos);
        // Journal without a receivable record: shown, not hidden.
        $this->assertSame('Piutang lain', $pos['piutang']['baris'][0]['nama']);
    }

    private function assertSesuaiTotal(array $pos): void
    {
        foreach ($pos as $p) {
            $this->assertEqualsWithDelta($p['total'], array_sum(array_column($p['baris'], 'saldo')), 0.01, $p['judul']);
        }
    }

    public function test_receivables_are_listed_per_customer_on_the_date(): void
    {
        $id = $this->user->umkm->id;
        foreach (['Ani' => 500000, 'Budi' => 100000] as $nama => $nominal) {
            $pelanggan = Pelanggan::create(['umkm_id' => $id, 'nama_pelanggan' => $nama, 'no_whatsapp' => '628120000000']);
            $piutang[$nama] = Piutang::create([
                'umkm_id' => $id, 'pelanggan_id' => $pelanggan->id, 'kode_piutang' => "PT-{$nama}",
                'tanggal' => '2026-11-05', 'jatuh_tempo' => '2026-12-05', 'nominal_awal' => $nominal, 'sisa' => $nominal,
            ]);
        }
        $piutang['Budi']->catatPembayaran(100000, '2026-11-20');
        $this->transaksi('2026-11-20', '111', '113', 100000);
        $piutang['Ani']->catatPembayaran(200000, '2026-12-02', null, null, '2026-12-30');
        $this->transaksi('2026-12-02', '111', '113', 200000);

        $baris = fn (string $bulan) => $this->halaman($bulan)->viewData('calk')['pos']['piutang']['baris'];
        $this->assertEquals([['nama' => 'Ani', 'saldo' => 500000.0]], $baris('2026-11'));
        $this->assertEquals([['nama' => 'Ani', 'saldo' => 300000.0]], $baris('2026-12'));
    }

    public function test_stock_is_listed_per_item_and_long_lists_are_shortened(): void
    {
        $umkm = $this->user->umkm;
        $umkm->update(['rumpun' => 'barang', 'memiliki_persediaan' => 1, 'inventory_method' => 'Average']);
        for ($i = 1; $i <= 12; $i++) {
            $bahan = BahanBaku::create(['kode_bahan' => "BB{$i}", 'umkm_id' => $umkm->id, 'nama_bahan' => "Bahan {$i}", 'satuan' => 'kg', 'stok_awal' => 0]);
            StokMutasi::create(['umkm_id' => $umkm->id, 'bahan_id' => $bahan->id, 'tanggal' => '2026-11-03', 'jenis' => 'MASUK',
                'qty' => $i, 'harga_unit' => 1000, 'ref_tipe' => 'pembelian', 'ref_id' => $i]);
        }

        $pos = $this->halaman()->viewData('calk')['pos'];
        $this->assertSesuaiTotal($pos);
        $this->assertEquals(78000.0, $pos['persediaan']['total']);
        $this->assertCount(10, $pos['persediaan']['baris']);
        $this->assertSame('Bahan 12 (12 kg)', $pos['persediaan']['baris'][0]['nama']);
        $this->assertEquals(['nama' => 'Barang lain (3)', 'saldo' => 6000.0], $pos['persediaan']['baris'][9]);
        $this->assertSame([3, 4, 5, 6, 7, 8, 9, 10], array_values(array_column($pos, 'nomor')));

        // Perpetual: the books decide the total, so a difference gets its own line.
        $umkm->update(['recording_method' => 'perpetual']);
        $this->transaksi('2026-11-03', '114', '111', 80000);
        $pos = $this->halaman()->viewData('calk')['pos'];
        $this->assertEquals(['nama' => 'Selisih dengan pembukuan', 'saldo' => 2000.0], end($pos['persediaan']['baris']));
        $this->assertSesuaiTotal($pos);
    }

    public function test_statements_refer_to_the_note_numbers(): void
    {
        $this->halaman()->assertSee('(Catatan 4)')->assertSeeInOrder(['PENDAPATAN USAHA', '(Catatan 7)', 'BEBAN OPERASIONAL', '(Catatan 8)']);
        foreach (['laba_rugi', 'neraca'] as $laporan) {
            $this->ke($this->user, route("umkm.export.{$laporan}", ['bulan' => '2026-11', 'format' => 'pdf']))->assertOk();
        }

        $l2 = $this->buatUmkm([], 'L2');
        $this->ke($l2, '/umkm/laporan')->assertOk()->assertDontSee('(Catatan');
        $this->ke($l2, route('umkm.export.laba_rugi', ['format' => 'pdf']))->assertOk();
    }

    public function test_profit_and_loss_pdf_has_one_line_per_revenue_account(): void
    {
        $this->transaksi('2026-11-06', '111', '400', 250000);
        $umkm = $this->user->umkm;
        $this->sebagai($this->user);
        $html = view('exports.pdf.laba_rugi', app(LabaModalService::class)->labaRugi($umkm, '2026-11-01', '2026-11-30')
            + ['umkm' => $umkm, 'title' => 'Uji'])->render();

        $this->assertSame(1, substr_count($html, 'Akun 400'));
        $this->assertStringContainsString(format_angka(850000), $html);
    }

    public function test_general_data_and_policies_follow_the_business(): void
    {
        $respons = $this->halaman()->assertSee('Catatan atas Laporan Keuangan (CaLK)')
            ->assertSee('mengacu pada SAK EMKM')->assertDontSee('sesuai dengan SAK EMKM');
        $calk = $respons->viewData('calk');
        $this->assertSame('Bolu Uji', $calk['umum']['Nama usaha']);
        $this->assertArrayNotHasKey('NIB', $calk['umum']);
        $this->assertArrayNotHasKey('Persediaan', $calk['kebijakan']);
        $this->assertStringContainsString('Belum ada aset tetap', $calk['kebijakan']['Aset tetap']);

        $this->user->umkm->update(['rumpun' => 'barang', 'recording_method' => 'perpetual', 'inventory_method' => 'FIFO']);
        $this->transaksi('2026-11-20', '121', '111', 100000);
        $kebijakan = $this->halaman()->viewData('calk')['kebijakan'];
        $this->assertSame('Dicatat secara perpetual dan dinilai dengan metode masuk pertama keluar pertama (FIFO).', $kebijakan['Persediaan']);
        $this->assertSame('Penyusutan tidak dihitung otomatis.', $kebijakan['Aset tetap']);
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
            ->assertSee('Catatan untuk KADIN.')->assertDontSee('Simpan catatan');
    }
}

<?php

namespace Tests\Feature;

use App\Models\OpsiPendampingan;
use App\Services\RekomendasiPendampinganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/**
 * FR-36: rule-based mentoring recommendation measured when the UMKM sends a re-assessment,
 * shown to Admin with the point breakdown and pre-checked options.
 */
class RekomendasiPendampinganTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
        $this->buatPeriode();
    }

    private function kirimDari(string $kodeLevel, string $lama, string $baru): array
    {
        $u = $this->umkmAktif(['nama_usaha' => 'Toko Uji'], $kodeLevel);
        $this->buatPenilaianLama($u, $lama, $kodeLevel);
        $this->kirimUlang($u, $baru)->assertRedirect();

        return [$u, $this->ulangDari($u)];
    }

    private function idOpsi(string $kode): int
    {
        return OpsiPendampingan::where('kode', $kode)->value('id');
    }

    public function test_seed_holds_five_core_and_two_optional_options(): void
    {
        $this->assertSame(5, OpsiPendampingan::where('kelompok', 'inti')->count());
        $this->assertSame(2, OpsiPendampingan::where('kelompok', 'opsional')->whereNull('tingkat_minimal')->count());
    }

    public function test_two_level_drop_with_lower_omzet_bracket_is_heavy(): void
    {
        [, $n] = $this->kirimDari('L3', 'cccc', 'aaaa'); // L3 -> L1 (+4), omzet c -> a (+2)

        $this->assertSame('berat', $n->tingkat_pendampingan);
        $this->assertSame(6, $n->rincian_pendampingan['poin']);
        $this->assertSame(['Level turun 2 tingkat', 'Pilihan omzet turun ke kelompok lebih rendah'],
            array_column($n->rincian_pendampingan['faktor'], 'label'));
    }

    public function test_one_level_drop_without_omzet_change_is_light(): void
    {
        [, $n] = $this->kirimDari('L2', 'abcb', 'abab'); // 8 (L2) -> 6 (L1): +2, omzet a -> a

        $this->assertSame('ringan', $n->tingkat_pendampingan);
        $this->assertSame(2, $n->rincian_pendampingan['poin']);
    }

    public function test_same_level_and_score_is_stagnant_light(): void
    {
        [, $n] = $this->kirimDari('L2', 'bbab', 'bbab');

        $this->assertSame('ringan', $n->tingkat_pendampingan);
        $this->assertSame(['Stagnan: level tetap dan skor tidak naik'], array_column($n->rincian_pendampingan['faktor'], 'label'));
    }

    public function test_level_up_needs_no_mentoring(): void
    {
        [, $n] = $this->kirimDari('L1', 'aaaa', 'cccc');

        $this->assertSame('tidak', $n->tingkat_pendampingan);
        $this->assertSame([], app(RekomendasiPendampinganService::class)->idTercentang('tidak'));
    }

    public function test_stagnant_twice_with_omzet_down_from_books_is_medium(): void
    {
        $u = $this->umkmAktif(['nama_usaha' => 'Toko Uji'], 'L1');
        $lalu = $this->buatPenilaianLama($u, 'abab', 'L1');
        $lalu->update([
            'jenis' => 'ulang', 'arah_rekomendasi' => 'tetap', 'status_peninjauan' => 'selesai',
            'data_sistem' => ['omzet' => ['nilai' => 100_000_000]],
        ]);
        $this->catatJurnal($u->umkm->id, now()->subDays(4)->toDateString(), '400', 0, 50_000_000);

        $this->kirimUlang($u, 'abab');
        $n = $this->ulangDari($u);

        $this->assertSame('sedang', $n->tingkat_pendampingan);
        $this->assertSame([
            'Omzet pembukuan turun 50%',
            'Stagnan: level tetap dan skor tidak naik',
            'Stagnan juga pada penilaian sebelumnya',
        ], array_column($n->rincian_pendampingan['faktor'], 'label'));
    }

    public function test_pre_checked_options_follow_the_level_of_need(): void
    {
        $layanan = app(RekomendasiPendampinganService::class);
        $opsional = [$this->idOpsi('literasi_keuangan'), $this->idOpsi('literasi_teknologi')];

        $this->assertEqualsCanonicalizing(
            array_merge([$this->idOpsi('promosi_medsos'), $this->idOpsi('caption')], $opsional),
            $layanan->idTercentang('ringan')
        );
        $this->assertContains($this->idOpsi('live_jualan'), $layanan->idTercentang('sedang'));
        $this->assertNotContains($this->idOpsi('kemasan'), $layanan->idTercentang('sedang'));
        $this->assertContains($this->idOpsi('kemasan'), $layanan->idTercentang('berat'));
    }

    public function test_admin_review_shows_level_of_need_breakdown_and_options(): void
    {
        [, $n] = $this->kirimDari('L3', 'cccc', 'aaaa');

        $this->sebagai($this->buatAdminK3())->get(route('admin.penilaian-ulang.show', $n->id))
            ->assertOk()
            ->assertSee('Rekomendasi pendampingan')
            ->assertSee('Berat')
            ->assertSee('Level turun 2 tingkat')
            ->assertSee('Kemasan (packaging)')
            ->assertSee('Literasi keuangan')
            ->assertSee('saran sistem');
    }

    public function test_older_submission_without_stored_level_is_computed_on_review(): void
    {
        [, $n] = $this->kirimDari('L2', 'abcb', 'abab');
        $n->update(['tingkat_pendampingan' => null, 'rincian_pendampingan' => null]);

        $hasil = app(RekomendasiPendampinganService::class)->untuk($n->fresh());

        $this->assertSame('ringan', $hasil['tingkat']);
    }

    public function test_umkm_cannot_open_admin_mentoring_pages(): void
    {
        $u = $this->umkmAktif([], 'L2');

        $this->sebagai($u)->get(route('admin.pendampingan.index'))->assertRedirect(route('admin.login'));
    }
}

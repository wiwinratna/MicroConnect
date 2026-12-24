<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\PenilaianLevel;
use App\Services\Notifikasi\TemplatPesan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/**
 * Owner decision 2026-12-09: the coaching follow-up the admin writes when setting the level
 * reaches the UMKM (result page and result notification); the review note stays admin-only.
 */
class TindakLanjutPembinaanTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
        $this->buatPeriode(['nama' => 'Penilaian Ulang Uji']);
    }

    private function tinjau(array $isian, string $kodeLevel = 'L2'): array
    {
        $u = $this->umkmAktif(['nama_usaha' => 'Bolu Uji'], 'L3');
        $this->kirimUlang($u, 'aaaa');
        $n = $this->ulangDari($u);
        $this->sebagai($this->buatAdminK3())->post(route('admin.penilaian-ulang.tetapkan', $n->id), array_merge([
            'level_akhir_id' => $this->levelKode($kodeLevel)->id,
        ], $isian))->assertSessionHasNoErrors();

        return [$u, $n->fresh()];
    }

    private function pesan($u, string $saluran): ?string
    {
        return Notifikasi::where('jenis', 'hasil_penilaian')->where('umkm_id', $u->umkm->id)
            ->where('saluran', $saluran)->value('isi');
    }

    public function test_follow_up_reaches_the_umkm_and_the_review_note_does_not(): void
    {
        [$u, $n] = $this->tinjau([
            'level_akhir_id'          => $this->levelKode('L1')->id,
            'tindak_lanjut_pembinaan' => 'Ikut pembinaan pencatatan tanggal 15 Januari 2027',
            'catatan_peninjauan'      => 'Catatan internal admin',
        ]);

        $this->assertSame(
"Hasil penilaian level usaha Anda di MINNECT.

Nama usaha: Bolu Uji
" . $this->barisPeriode() . "
Level: Level 1 - Dasar
Tindak lanjut pembinaan: Ikut pembinaan pencatatan tanggal 15 Januari 2027" . "

Rinciannya ada di menu Penilaian > Hasil Penilaian.",
            $this->pesan($u, 'whatsapp')
        );
        $this->assertStringContainsString('Tindak lanjut pembinaan:', (string) $this->pesan($u, 'aplikasi'));

        $this->sebagai($u)->get(route('umkm.penilaian.index'))->assertOk()
            ->assertSee('id="tindak-lanjut-' . $n->id . '"', false)
            ->assertSee('Ikut pembinaan pencatatan tanggal 15 Januari 2027')
            ->assertDontSee('Catatan internal admin');
    }

    public function test_reason_and_follow_up_are_separate_sentences(): void
    {
        [$u] = $this->tinjau([
            'level_akhir_id'          => $this->levelKode('L2')->id,
            'alasan'                  => 'Pencatatan belum rutin',
            'tindak_lanjut_pembinaan' => 'Pendampingan bulan depan.',
        ]);

        $this->assertSame(
"Hasil penilaian level usaha Anda di MINNECT.

Nama usaha: Bolu Uji
" . $this->barisPeriode() . "
Level: Level 2 - Berkembang
Alasan: Pencatatan belum rutin
Tindak lanjut pembinaan: Pendampingan bulan depan." . "

Rinciannya ada di menu Penilaian > Hasil Penilaian.",
            $this->pesan($u, 'whatsapp')
        );
    }

    public function test_without_follow_up_the_message_and_page_stay_as_before(): void
    {
        [$u, $n] = $this->tinjau(['level_akhir_id' => $this->levelKode('L1')->id]);

        $this->assertSame("Hasil penilaian level usaha Anda di MINNECT.

Nama usaha: Bolu Uji
" . $this->barisPeriode() . "
Level: Level 1 - Dasar" . "

Rinciannya ada di menu Penilaian > Hasil Penilaian.", $this->pesan($u, 'whatsapp'));
        $this->sebagai($u)->get(route('umkm.penilaian.index'))->assertOk()
            ->assertDontSee('id="tindak-lanjut-' . $n->id . '"', false);
        $this->assertSame(
            "Hasil penilaian level usaha Anda di MINNECT.

Nama usaha: B
Level: Dasar

Rinciannya ada di menu Penilaian > Hasil Penilaian.",
            TemplatPesan::render('hasil_penilaian', ['nama_usaha' => 'B', 'level_akhir' => 'Dasar', 'alasan_jika_berbeda' => ''])
        );
    }

    /** Period line of the result message (2026-12-10). */
    private function barisPeriode(): string
    {
        $p = \App\Models\PeriodePenilaian::firstOrFail();

        return 'Periode: ' . $p->nama . ' (' . $p->tanggal_mulai->translatedFormat('j F Y') . ' - ' . $p->tanggal_selesai->translatedFormat('j F Y') . ')';
    }
}

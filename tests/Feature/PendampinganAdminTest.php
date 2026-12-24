<?php

namespace Tests\Feature;

use App\Models\OpsiPendampingan;
use App\Models\PenilaianLevel;
use App\Models\PenilaianPendampingan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/**
 * Owner decision 2026-12-10: the Pendampingan menu shows one row per UMKM per assessment
 * period with tabs and a detail page; a reviewed assessment can be sent from the Admin's
 * WhatsApp with its period and mentoring offer.
 */
class PendampinganAdminTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
        $this->buatPeriode(['nama' => 'Penilaian Ulang 2026']);
        $this->admin = $this->buatAdminK3();
    }

    private function id(string $kode): int
    {
        return OpsiPendampingan::where('kode', $kode)->value('id');
    }

    /** UMKM L2 dropping to L1, reviewed with $opsi offered; $menunggu leaves it unreviewed. */
    private function ditinjau(array $opsi, string $nama, ?string $wa = '081211110000', bool $menunggu = false): array
    {
        $u = $this->umkmAktif(['nama_usaha' => $nama, 'no_whatsapp' => $wa], 'L2');
        $this->buatPenilaianLama($u, 'abcb', 'L2');
        $this->kirimUlang($u, 'abab');
        $n = $this->ulangDari($u);

        if (!$menunggu) {
            $this->sebagai($this->admin)->post(route('admin.penilaian-ulang.tetapkan', $n->id), [
                'level_akhir_id' => $this->levelKode('L1')->id, 'pendampingan' => $opsi,
            ])->assertRedirect();
        }

        return [$u, $n->fresh()];
    }

    private function jawabTawaran(User $u, PenilaianLevel $n, string $aksi, array $pilih = []): void
    {
        $this->sebagai($u)->post(route('umkm.penilaian.pendampingan', $n->id), ['aksi' => $aksi, 'pilih' => $pilih]);
    }

    private function daftar(string $status)
    {
        return $this->sebagai($this->admin)->get(route('admin.pendampingan.index', ['status' => $status]))->assertOk();
    }

    public function test_one_row_per_umkm_with_counts_and_detail_link(): void
    {
        $opsi = [$this->id('promosi_medsos'), $this->id('caption'), $this->id('poster')];
        [$u, $n] = $this->ditinjau($opsi, 'Toko Satu');
        $this->jawabTawaran($u, $n, 'ikuti', $opsi);

        $html = $this->daftar('diminta')->assertSee('Toko Satu')->assertSee('Penilaian Ulang 2026')->getContent();

        $this->assertSame(1, substr_count($html, route('admin.pendampingan.show', $n->id)));
        $this->assertSame(1, substr_count($html, '<div class="fw-semibold">Toko Satu</div>'));
    }

    public function test_tabs_follow_the_umkm_answer_and_progress(): void
    {
        [$a, $na] = $this->ditinjau([$this->id('caption')], 'Toko Menunggu');
        [$b, $nb] = $this->ditinjau([$this->id('caption')], 'Toko Menolak');
        [$c, $nc] = $this->ditinjau([$this->id('caption'), $this->id('poster')], 'Toko Ikut');
        $this->jawabTawaran($b, $nb, 'tolak');
        $this->jawabTawaran($c, $nc, 'ikuti', [$this->id('caption'), $this->id('poster')]);

        $this->daftar('menunggu')->assertSee('Toko Menunggu')->assertDontSee('Toko Menolak')->assertDontSee('Toko Ikut');
        $this->daftar('tidak_ikut')->assertSee('Toko Menolak')->assertDontSee('Toko Ikut');
        $this->daftar('diminta')->assertSee('Toko Ikut')->assertDontSee('Toko Menunggu');

        // Done only once every requested option is done.
        $baris = PenilaianPendampingan::where('penilaian_id', $nc->id)->where('status', 'dipilih')->get();
        $this->sebagai($this->admin)->patch(route('admin.pendampingan.selesai', $baris[0]->id));
        $this->flushSession(); // drop the "ditandai selesai" toast, which names the UMKM
        $this->daftar('selesai')->assertDontSee('Toko Ikut');
        $this->sebagai($this->admin)->patch(route('admin.pendampingan.selesai', $baris[1]->id));
        $this->flushSession();
        $this->daftar('selesai')->assertSee('Toko Ikut');
        $this->daftar('diminta')->assertDontSee('Toko Ikut');
    }

    public function test_option_filter_lists_umkm_that_asked_for_it(): void
    {
        [$a, $na] = $this->ditinjau([$this->id('caption'), $this->id('kemasan')], 'Toko Kemasan');
        [$b, $nb] = $this->ditinjau([$this->id('caption'), $this->id('kemasan')], 'Toko Caption');
        $this->jawabTawaran($a, $na, 'ikuti', [$this->id('kemasan')]);
        $this->jawabTawaran($b, $nb, 'ikuti', [$this->id('caption')]);

        $this->sebagai($this->admin)->get(route('admin.pendampingan.index', ['status' => 'diminta', 'opsi' => $this->id('kemasan')]))
            ->assertOk()->assertSee('Toko Kemasan')->assertDontSee('Toko Caption');
    }

    public function test_detail_lists_options_and_marks_one_done(): void
    {
        [$u, $n] = $this->ditinjau([$this->id('promosi_medsos'), $this->id('literasi_keuangan')], 'Toko Detail');
        $this->jawabTawaran($u, $n, 'ikuti', [$this->id('promosi_medsos')]);

        $this->sebagai($this->admin)->get(route('admin.pendampingan.show', $n->id))
            ->assertOk()
            ->assertSee('Pendampingan')->assertSee('Toko Detail')->assertSee('Penilaian Ulang 2026')
            ->assertSee('Promosi media sosial')->assertSee('Literasi keuangan')
            ->assertSee('Diminta')->assertSee('Tidak dipilih')->assertSee('Tandai selesai')
            ->assertSee('Level turun 1 tingkat');

        $baris = PenilaianPendampingan::where('penilaian_id', $n->id)->where('status', 'dipilih')->firstOrFail();
        $this->sebagai($this->admin)->from(route('admin.pendampingan.show', $n->id))
            ->patch(route('admin.pendampingan.selesai', $baris->id))
            ->assertRedirect(route('admin.pendampingan.show', $n->id));
        $this->assertSame('selesai', $baris->fresh()->status);
    }

    public function test_detail_needs_an_offer_and_option_page_still_opens(): void
    {
        [, $n] = $this->ditinjau([], 'Toko Tanpa Tawaran');

        $this->sebagai($this->admin)->get(route('admin.pendampingan.show', $n->id))->assertNotFound();
        $this->sebagai($this->admin)->get(route('admin.pendampingan.opsi.index'))->assertOk()->assertSee('Tambah opsi');
    }

    public function test_reviewed_assessment_offers_wa_button_with_period_and_offer(): void
    {
        [, $n] = $this->ditinjau([$this->id('caption')], 'Toko WA');
        $p = $n->periode;

        $isi = "Hasil penilaian level usaha Anda di MINNECT.\n\nNama usaha: Toko WA\n"
            . 'Periode: Penilaian Ulang 2026 (' . $p->tanggal_mulai->translatedFormat('j F Y') . ' - ' . $p->tanggal_selesai->translatedFormat('j F Y') . ")\n"
            . "Level: Level 1 - Dasar\n\nKADIN menawarkan pendampingan untuk usaha Anda:\n- Membuat caption menarik\n";

        $this->sebagai($this->admin)->get(route('admin.penilaian-ulang.show', $n->id))
            ->assertOk()
            ->assertSee('Kirim hasil lewat WA')
            ->assertSee('https://wa.me/6281211110000?text=' . rawurlencode($isi), false);
    }

    public function test_no_wa_button_before_review_or_without_number(): void
    {
        [, $menunggu] = $this->ditinjau([], 'Toko Menunggu', menunggu: true);
        [, $tanpaNomor] = $this->ditinjau([], 'Toko Tanpa Nomor', wa: null);

        $this->sebagai($this->admin)->get(route('admin.penilaian-ulang.show', $menunggu->id))->assertOk()->assertDontSee('Kirim hasil lewat WA');
        $this->sebagai($this->admin)->get(route('admin.penilaian-ulang.show', $tanpaNomor->id))->assertOk()->assertDontSee('Kirim hasil lewat WA');
    }
}

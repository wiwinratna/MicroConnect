<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\OpsiPendampingan;
use App\Models\PenilaianLevel;
use App\Models\PenilaianPendampingan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/**
 * FR-37 to FR-39, BR-16: Admin offers mentoring with the level decision, the UMKM answers once,
 * Admin follows up per option and manages the option list. WhatsApp only carries the notice.
 */
class AlurPendampinganTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
        $this->buatPeriode();
    }

    private function id(string $kode): int
    {
        return OpsiPendampingan::where('kode', $kode)->value('id');
    }

    /** UMKM L2 dropping to L1 (light: promotion + caption suggested), reviewed with $opsi offered. */
    private function ditinjau(array $opsi, string $nama = 'Toko Uji'): array
    {
        $u = $this->umkmAktif(['nama_usaha' => $nama], 'L2');
        $this->buatPenilaianLama($u, 'abcb', 'L2');
        $this->kirimUlang($u, 'abab');
        $n = $this->ulangDari($u);

        $this->sebagai($this->buatAdminK3())->post(route('admin.penilaian-ulang.tetapkan', $n->id), [
            'level_akhir_id' => $this->levelKode('L1')->id,
            'pendampingan'   => $opsi,
        ])->assertRedirect(route('admin.penilaian-ulang.index'));

        return [$u, $n->fresh()];
    }

    private function jawabTawaran(User $u, PenilaianLevel $n, string $aksi, array $pilih = [])
    {
        return $this->sebagai($u)->post(route('umkm.penilaian.pendampingan', $n->id), ['aksi' => $aksi, 'pilih' => $pilih]);
    }

    public function test_offer_is_saved_with_source_and_notice_mentions_it(): void
    {
        [, $n] = $this->ditinjau([$this->id('promosi_medsos'), $this->id('kemasan')]);

        $this->assertSame('ringan', $n->tingkat_pendampingan);
        $this->assertSame('sistem', $n->pendampingan()->where('opsi_id', $this->id('promosi_medsos'))->value('sumber'));
        $this->assertSame('admin', $n->pendampingan()->where('opsi_id', $this->id('kemasan'))->value('sumber'));
        $this->assertSame(2, $n->pendampingan()->where('status', 'ditawarkan')->count());

        $p = \App\Models\PeriodePenilaian::firstOrFail();
        $harapan = "Hasil penilaian level usaha Anda di MINNECT.\n\n"
            . "Nama usaha: Toko Uji\n"
            . 'Periode: Penilaian Ulang Uji (' . $p->tanggal_mulai->translatedFormat('j F Y') . ' - ' . $p->tanggal_selesai->translatedFormat('j F Y') . ")\n"
            . "Level: Level 1 - Dasar\n\n"
            . "KADIN menawarkan pendampingan untuk usaha Anda:\n"
            . "- Promosi media sosial\n"
            . "- Kemasan (packaging)\n"
            . "Silakan masuk untuk memilih ikut atau tidak:\n" . route('login') . "\n\n"
            . 'Rinciannya ada di menu Penilaian > Hasil Penilaian.';

        foreach (['whatsapp', 'aplikasi'] as $saluran) {
            $this->assertSame($harapan, Notifikasi::where('jenis', 'hasil_penilaian')->where('saluran', $saluran)->value('isi'));
        }
    }

    public function test_no_offer_means_no_mentoring_line_in_notice(): void
    {
        [, $n] = $this->ditinjau([]);

        $this->assertSame(0, $n->pendampingan()->count());
        $this->assertStringNotContainsString('pendampingan',
            Notifikasi::where('jenis', 'hasil_penilaian')->where('saluran', 'whatsapp')->value('isi'));
    }

    public function test_inactive_option_cannot_be_offered(): void
    {
        OpsiPendampingan::whereKey($this->id('kemasan'))->update(['aktif' => false]);
        $u = $this->umkmAktif([], 'L2');
        $this->kirimUlang($u, 'abab');
        $n = $this->ulangDari($u);

        $this->sebagai($this->buatAdminK3())->post(route('admin.penilaian-ulang.tetapkan', $n->id), [
            'level_akhir_id' => $this->levelKode('L1')->id, 'pendampingan' => [$this->id('kemasan')],
        ])->assertSessionHasErrors('pendampingan.0');

        $this->assertSame('menunggu', $n->fresh()->status_peninjauan);
    }

    public function test_umkm_sees_offer_and_chooses_some_once(): void
    {
        [$u, $n] = $this->ditinjau([$this->id('promosi_medsos'), $this->id('caption'), $this->id('literasi_keuangan')]);

        $this->sebagai($u)->get(route('umkm.penilaian.index'))
            ->assertOk()->assertSee('Tawaran Pendampingan dari KADIN')->assertSee('Ikuti yang Dipilih')->assertSee('Tanya lewat Tiket');

        $this->jawabTawaran($u, $n, 'ikuti', [$this->id('promosi_medsos'), $this->id('kemasan')]) // kemasan not offered: ignored
            ->assertRedirect(route('umkm.penilaian.index'))->assertSessionHas('success');

        $status = $n->pendampingan()->pluck('status', 'opsi_id');
        $this->assertSame('dipilih', $status[$this->id('promosi_medsos')]);
        $this->assertSame('tidak_dipilih', $status[$this->id('caption')]);
        $this->assertSame('tidak_dipilih', $status[$this->id('literasi_keuangan')]);
        $this->assertNotNull($n->fresh()->respon_pendampingan_pada);

        $this->jawabTawaran($u, $n, 'ikuti', [$this->id('caption')])->assertSessionHas('error');
        $this->assertSame('tidak_dipilih', $n->pendampingan()->where('opsi_id', $this->id('caption'))->value('status'));

        $this->sebagai($u)->get(route('umkm.penilaian.index'))->assertSee('Diikuti')->assertDontSee('Ikuti yang Dipilih');
    }

    public function test_umkm_can_decline_everything_but_not_follow_with_nothing_checked(): void
    {
        [$u, $n] = $this->ditinjau([$this->id('promosi_medsos'), $this->id('caption')]);

        $this->jawabTawaran($u, $n, 'ikuti', [])->assertSessionHas('error');
        $this->assertNull($n->fresh()->respon_pendampingan_pada);

        $this->jawabTawaran($u, $n, 'tolak', [$this->id('caption')])->assertSessionHas('success');
        $this->assertSame(2, $n->pendampingan()->where('status', 'tidak_dipilih')->count());
    }

    public function test_umkm_cannot_answer_another_umkms_offer(): void
    {
        [, $n] = $this->ditinjau([$this->id('promosi_medsos')]);
        $lain = $this->umkmAktif(['nama_usaha' => 'Toko Lain'], 'L2');
        $this->kirimUlang($lain, 'bbab'); // past the mandatory re-assessment redirect

        $this->jawabTawaran($lain, $n, 'ikuti', [$this->id('promosi_medsos')])->assertNotFound();
        $this->assertSame('ditawarkan', $n->pendampingan()->value('status'));
    }

    public function test_admin_lists_requests_per_option_and_marks_them_done(): void
    {
        [$u1, $n1] = $this->ditinjau([$this->id('promosi_medsos'), $this->id('caption')], 'Toko Promosi');
        [$u2, $n2] = $this->ditinjau([$this->id('caption')], 'Toko Caption');
        $this->jawabTawaran($u1, $n1, 'ikuti', [$this->id('promosi_medsos')]);
        $this->jawabTawaran($u2, $n2, 'ikuti', [$this->id('caption')]);
        $admin = $this->buatAdminK3();

        $this->sebagai($admin)->get(route('admin.pendampingan.index'))
            ->assertOk()->assertSee('Toko Promosi')->assertSee('Toko Caption');
        $this->sebagai($admin)->get(route('admin.pendampingan.index', ['opsi' => $this->id('caption')]))
            ->assertSee('Toko Caption')->assertDontSee('Toko Promosi');

        $baris = PenilaianPendampingan::where('penilaian_id', $n2->id)->where('status', 'dipilih')->first();
        $this->sebagai($admin)->patch(route('admin.pendampingan.selesai', $baris->id))->assertSessionHas('success');
        $this->assertSame('selesai', $baris->fresh()->status);
        $this->assertSame($admin->id, $baris->fresh()->diselesaikan_oleh);

        $this->sebagai($admin)->patch(route('admin.pendampingan.selesai', $baris->id))->assertSessionHas('error');
        $this->sebagai($admin)->get(route('admin.pendampingan.index', ['status' => 'selesai']))
            ->assertSee('Toko Caption')->assertDontSee('Toko Promosi');
    }

    public function test_admin_manages_options_without_delete(): void
    {
        $admin = $this->buatAdminK3();

        $this->sebagai($admin)->post(route('admin.pendampingan.opsi.store'), ['nama' => 'Foto produk', 'kelompok' => 'inti'])
            ->assertSessionHasErrors('tingkat_minimal');

        $this->sebagai($admin)->post(route('admin.pendampingan.opsi.store'), [
            'nama' => 'Foto produk', 'kelompok' => 'opsional', 'tingkat_minimal' => 'berat',
        ])->assertSessionHas('success');

        $foto = OpsiPendampingan::where('nama', 'Foto produk')->firstOrFail();
        $this->assertSame('foto_produk', $foto->kode);
        $this->assertNull($foto->tingkat_minimal); // optional options carry no level

        $this->sebagai($admin)->patch(route('admin.pendampingan.opsi.status', $foto->id));
        $this->assertFalse($foto->fresh()->aktif);

        $this->sebagai($admin)->get(route('admin.pendampingan.opsi.index'))->assertOk()->assertSee('Foto produk')->assertSee('Nonaktif');
    }
}

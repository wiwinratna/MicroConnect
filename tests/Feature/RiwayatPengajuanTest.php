<?php

namespace Tests\Feature;

use App\Models\PengajuanPendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPengajuan;
use Tests\TestCase;

/**
 * Admin sees decided submissions and, per applicant, how many times the
 * same email, WhatsApp number, or NIB was submitted and rejected before.
 */
class RiwayatPengajuanTest extends TestCase
{
    use RefreshDatabase, SiapkanPengajuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK2();
    }

    private function tolak(PengajuanPendaftaran $p, string $alasan): void
    {
        $this->actingAs($this->buatAdmin())
            ->post(route('admin.pengajuan.tolak', $p->id), ['alasan_penolakan' => $alasan])
            ->assertSessionHas('success');

        auth()->logout(); // registration is for guests only
    }

    public function test_history_lists_decisions_with_reason_and_admin_but_not_waiting(): void
    {
        $ditolak = $this->ajukan(['nama_usaha' => 'Usaha Ditolak', 'email' => 'a@example.test', 'no_wa' => '081200000001']);
        $this->tolak($ditolak, 'Alamat tidak ditemukan di Maps');

        $disetujui = $this->ajukan(['nama_usaha' => 'Usaha Disetujui', 'email' => 'b@example.test', 'no_wa' => '081200000002']);
        $this->setujui($disetujui, $this->level('L1'), null, $this->buatAdmin())->assertSessionHas('success');
        auth()->logout();

        $this->ajukan(['nama_usaha' => 'Usaha Menunggu', 'email' => 'c@example.test', 'no_wa' => '081200000003']);

        $this->actingAs($this->buatAdmin())
            ->get(route('admin.pengajuan.riwayat'))
            ->assertOk()
            ->assertSee('Usaha Ditolak')
            ->assertSee('Alamat tidak ditemukan di Maps')
            ->assertSee('Usaha Disetujui')
            ->assertSee('Level 1')
            ->assertSee('Admin Uji')
            ->assertDontSee('Usaha Menunggu');
    }

    public function test_history_filters_by_status_and_text(): void
    {
        $a = $this->ajukan(['nama_usaha' => 'Kopi Senja', 'email' => 'a@example.test', 'no_wa' => '081200000001']);
        $this->tolak($a, 'NIB tidak ditemukan di OSS');
        $b = $this->ajukan(['nama_usaha' => 'Roti Pagi', 'email' => 'b@example.test', 'no_wa' => '081200000002']);
        $this->setujui($b, $this->level('L1'), null, $this->buatAdmin());

        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get(route('admin.pengajuan.riwayat', ['status' => 'ditolak']))
            ->assertSee('Kopi Senja')->assertDontSee('Roti Pagi');

        $this->actingAs($admin)->get(route('admin.pengajuan.riwayat', ['cari' => 'roti']))
            ->assertSee('Roti Pagi')->assertDontSee('Kopi Senja');
    }

    public function test_resubmission_detail_shows_its_number_and_earlier_reasons(): void
    {
        $data = ['email' => 'ulang@example.test', 'no_wa' => '081200000009'];

        $this->tolak($this->ajukan($data), 'NIB tidak ditemukan di OSS');
        $this->tolak($this->ajukan($data), 'Alamat fiktif');
        $ketiga = $this->ajukan($data);

        $this->actingAs($this->buatAdmin())
            ->get(route('admin.pengajuan.show', $ketiga->id))
            ->assertOk()
            ->assertSee('Pengajuan ke-3 dari 3')
            ->assertSee('Sebelumnya ditolak 2')
            ->assertSee('NIB tidak ditemukan di OSS')
            ->assertSee('Alamat fiktif');
    }

    public function test_history_matches_same_nib_with_different_email(): void
    {
        $this->tolak($this->ajukan(['nib' => '1234567890123']), 'Data tidak lengkap');
        $baru = $this->ajukan(['nib' => '1234567890123', 'email' => 'lain@example.test', 'no_wa' => '081299999999']);

        $this->actingAs($this->buatAdmin())
            ->get(route('admin.pengajuan.show', $baru->id))
            ->assertSee('Pengajuan ke-2 dari 2')
            ->assertSee('Data tidak lengkap');
    }

    public function test_first_submission_says_never_submitted_before(): void
    {
        $p = $this->ajukan();

        $this->actingAs($this->buatAdmin())
            ->get(route('admin.pengajuan.show', $p->id))
            ->assertSee('Pengajuan ke-1 dari 1')
            ->assertSee('Belum pernah mengajukan sebelumnya');
    }

    public function test_waiting_list_marks_applicants_rejected_before(): void
    {
        $this->tolak($this->ajukan(['nama_usaha' => 'Usaha Ulang']), 'Alamat fiktif');
        $this->ajukan(['nama_usaha' => 'Usaha Ulang']);
        $this->ajukan(['nama_usaha' => 'Usaha Baru', 'email' => 'baru@example.test', 'no_wa' => '081277777777']);

        $halaman = $this->actingAs($this->buatAdmin())->get(route('admin.pengajuan.index'))->assertOk();

        $halaman->assertSee('Pernah ditolak 1', false);
        $this->assertSame(1, substr_count($halaman->getContent(), 'Pernah ditolak'));
    }

    public function test_history_needs_admin(): void
    {
        $this->get(route('admin.pengajuan.riwayat'))->assertRedirect();
    }
}

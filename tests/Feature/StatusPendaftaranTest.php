<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPengajuan;
use Tests\TestCase;

/** Applicants without an account check their latest submission with email + WhatsApp. */
class StatusPendaftaranTest extends TestCase
{
    use RefreshDatabase, SiapkanPengajuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK2();
    }

    private function cek(string $email = 'budi.baru@example.test', string $wa = '0812-3456-7890')
    {
        return $this->from(route('register.status'))->followingRedirects()
            ->post(route('register.status.cek'), ['email' => $email, 'no_wa' => $wa]);
    }

    private function tolak($p, string $alasan): void
    {
        $this->actingAs($this->buatAdmin())->post(route('admin.pengajuan.tolak', $p->id), ['alasan_penolakan' => $alasan]);
        auth()->logout();
    }

    public function test_status_page_is_public_and_linked_from_login(): void
    {
        $this->get(route('register.status'))->assertOk()->assertSee('Cek status pendaftaran');
        $this->get(route('umkm.login'))->assertSee(route('register.status'), false);
    }

    public function test_waiting_submission_is_reported_as_waiting(): void
    {
        $this->ajukan(['nama_usaha' => 'Warung Budi']);

        $this->cek()->assertOk()->assertSee('Warung Budi: menunggu verifikasi.');
    }

    public function test_rejected_submission_shows_reason_and_resubmit_link(): void
    {
        $this->tolak($this->ajukan(), 'Alamat tidak ditemukan di Maps');

        $this->cek(' BUDI.baru@example.test ', '+62 812 3456 7890')
            ->assertSee('belum dapat disetujui')
            ->assertSee('Alamat tidak ditemukan di Maps')
            ->assertSee('Ajukan ulang');
    }

    public function test_approved_submission_points_to_login(): void
    {
        $p = $this->ajukan();
        $this->setujui($p, $this->level('L1'));
        auth()->logout();

        $this->cek()->assertSee(': disetujui.', false)->assertSee('Ke halaman masuk');
    }

    public function test_email_with_other_whatsapp_number_reveals_nothing(): void
    {
        $this->tolak($this->ajukan(), 'Alasan rahasia');

        $this->cek('budi.baru@example.test', '081299999999')
            ->assertSee('Tidak ada pendaftaran dengan email dan nomor WhatsApp tersebut')
            ->assertDontSee('Alasan rahasia');
    }

    public function test_latest_submission_decides_the_status(): void
    {
        $this->tolak($this->ajukan(), 'Data tidak lengkap');
        $this->ajukan(['nama_usaha' => 'Warung Budi Baru']);

        $this->cek()->assertSee('Warung Budi Baru: menunggu verifikasi.')->assertDontSee('Data tidak lengkap');
    }

    public function test_login_with_rejected_email_points_to_status_page(): void
    {
        $this->tolak($this->ajukan(), 'Data tidak lengkap');

        $this->post(route('umkm.login.process'), ['email' => 'budi.baru@example.test', 'password' => 'apa-saja'])
            ->assertSessionHasErrors(['email' => 'Pendaftaran Anda belum disetujui. Lihat alasannya di halaman Cek status pendaftaran.']);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPengajuan;
use Tests\TestCase;

/** Admin sends the status message from their own WhatsApp (wa.me); inbox labels simulated rows honestly. */
class KirimWhatsappAdminTest extends TestCase
{
    use RefreshDatabase, SiapkanPengajuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK2();
    }

    public function test_rejection_leads_to_detail_with_whatsapp_link_carrying_the_reason(): void
    {
        $p = $this->ajukan(['no_wa' => '0812-3456-7890']);

        $halaman = $this->actingAs($this->buatAdmin())->followingRedirects()
            ->post(route('admin.pengajuan.tolak', $p->id), ['alasan_penolakan' => 'Alamat fiktif'])
            ->assertOk()
            ->assertSee('Kirim alasan penolakan');

        $html = $halaman->getContent();
        $this->assertStringContainsString('https://wa.me/6281234567890?text=', $html);
        $this->assertStringContainsString(rawurlencode("Alasan: Alamat fiktif
"), $html);
        // The rejection message carries the re-registration link itself (2026-12-10).
        $this->assertStringContainsString(rawurlencode("daftar ulang di:
" . route('register')), $html);
    }

    public function test_waiting_submission_offers_registration_confirmation(): void
    {
        $p = $this->ajukan();

        $this->actingAs($this->buatAdmin())->get(route('admin.pengajuan.show', $p->id))
            ->assertSee('Kirim konfirmasi pendaftaran')
            ->assertSee('Status: menunggu verifikasi Admin KADIN');
    }

    public function test_approved_submission_link_has_password_but_preview_hides_it(): void
    {
        $p = $this->ajukan();
        $this->setujui($p, $this->level('L1'), null, $this->buatAdmin());

        $html = $this->actingAs($this->buatAdmin())->get(route('admin.pengajuan.show', $p->id))
            ->assertSee('Kirim info akun aktif')
            ->assertSee('Kata sandi awal: ••••••••', false)
            ->getContent();

        $this->assertStringContainsString(rawurlencode('Kata sandi awal: ' . self::SANDI_AWAL), $html);
        $this->assertStringNotContainsString(rawurlencode(route('register.status')), $html);
    }

    public function test_inbox_labels_whatsapp_rows_as_simulated_in_simulation_mode(): void
    {
        $this->ajukan();
        config(['minect.notif_driver' => 'simulasi']);

        $this->actingAs($this->buatAdmin())->get(route('admin.notifikasi.index', ['saluran' => 'whatsapp']))
            ->assertSee('Mode simulasi.')
            ->assertSee('Dicatat (simulasi)');
    }

    public function test_inbox_shows_real_status_when_whatsapp_driver_is_on(): void
    {
        $this->ajukan();
        config(['minect.notif_driver' => 'whatsapp']);

        $this->actingAs($this->buatAdmin())->get(route('admin.notifikasi.index', ['saluran' => 'whatsapp']))
            ->assertDontSee('Mode simulasi.')
            ->assertDontSee('Dicatat (simulasi)')
            ->assertSee('Terkirim');
    }
}

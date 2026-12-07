<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/** The Profile page follows the registration WhatsApp rule and keeps the account number in step. */
class NomorWaProfilTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private function kirim($user, ?string $nomor)
    {
        return $this->sebagai($user)->put(route('umkm.profile.update'), [
            'name' => 'Pemilik', 'email' => $user->email, 'no_whatsapp' => $nomor,
        ]);
    }

    public function test_changing_whatsapp_updates_the_account_number_used_by_notifications(): void
    {
        $this->siapkanK3();
        $saya = $this->buatUmkm(['rumpun' => 'barang', 'no_whatsapp' => '6281200000001'], 'L2');
        $saya->forceFill(['no_wa' => '6281200000001'])->save();

        $this->kirim($saya, '6281200000001')->assertSessionHasNoErrors();
        $this->kirim($saya, '0812-9999-0000')->assertSessionHasNoErrors();

        $saya->refresh();
        $this->assertSame('6281299990000', $saya->no_wa);
        $this->assertSame('6281299990000', $saya->umkm->no_whatsapp);
    }

    public function test_number_of_another_account_or_legacy_umkm_is_rejected(): void
    {
        $this->siapkanK3();
        $saya = $this->buatUmkm(['rumpun' => 'barang'], 'L2');
        $this->buatUmkm(['rumpun' => 'barang'], 'L2')->forceFill(['no_wa' => '6281211112222'])->save();
        $this->buatUmkm(['rumpun' => 'jasa', 'no_whatsapp' => '0812 3333 4444'], 'L2');

        $this->kirim($saya, '081211112222')
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp ini sudah dipakai akun lain.']);
        $this->kirim($saya, '6281233334444')
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp ini sudah dipakai akun lain.']);
        $this->kirim($saya, '12345')->assertSessionHasErrors('no_whatsapp');
        $this->assertNull($saya->refresh()->no_wa);
    }
}

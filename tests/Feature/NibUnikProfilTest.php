<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/** A UMKM may keep its own NIB on the Profile page but not take another UMKM's NIB. */
class NibUnikProfilTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    public function test_profile_keeps_own_nib_and_rejects_other_umkm_nib(): void
    {
        $this->siapkanK3();
        $saya = $this->buatUmkm(['rumpun' => 'barang', 'nib' => '1111111111111'], 'L2');
        $this->buatUmkm(['rumpun' => 'barang', 'nib' => '2222222222222'], 'L2');

        $kirim = fn (string $nib) => $this->sebagai($saya)->put(route('umkm.profile.update'), [
            'name' => 'Pemilik', 'email' => $saya->email, 'no_whatsapp' => '081277770002', 'nib' => $nib,
        ]);

        $kirim('1111111111111')->assertSessionHasNoErrors();
        $kirim('2222222222222')->assertSessionHasErrors(['nib' => 'NIB ini sudah terdaftar pada UMKM lain.']);
    }

    public function test_profile_uses_business_account_labels(): void
    {
        $this->siapkanK3();
        $saya = $this->buatUmkm(['rumpun' => 'barang'], 'L2');

        $this->sebagai($saya)->get(route('umkm.profile'))->assertOk()
            ->assertSee('Email usaha (dipakai untuk masuk)')
            ->assertSee('Nomor WhatsApp usaha');
    }
}

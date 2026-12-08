<?php

namespace Tests\Feature;

use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * After login a new UMKM is reminded to complete the Profil UMKM until the form is saved
 * once; the inventory section explains each method in plain words (owner request 2026-11-28).
 */
class PengingatProfilTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function masuk(User $u)
    {
        return $this->post(route('umkm.login.process'), ['email' => $u->email, 'password' => 'rahasia123']);
    }

    public function test_login_reminds_until_profile_is_saved(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji', 'rumpun' => 'barang', 'memiliki_persediaan' => true]);

        $this->masuk($u)->assertRedirect(route('umkm.dashboard'))->assertSessionHas('ingatkan_profil', true);
        $this->get(route('umkm.dashboard'))->assertOk()
            ->assertSee('Lengkapi Profil UMKM')->assertSee('Langkah pertama: lengkapi Profil UMKM')
            ->assertDontSee('@if(', false)->assertDontSee('@endif', false);

        $this->sebagai($u)->put(route('umkm.profile.update'), [
            'name' => $u->name, 'email' => $u->email, 'nama_usaha' => 'Toko Uji',
            'alamat' => 'Jl. Uji', 'no_whatsapp' => '081200000000',
            'recording_method' => 'perpetual', 'inventory_method' => 'FIFO',
        ])->assertRedirect(route('umkm.profile'));

        $umkm = Umkm::where('user_id', $u->id)->first();
        $this->assertNotNull($umkm->profil_dikonfirmasi_pada);
        $this->assertSame('perpetual', $umkm->recording_method);

        auth()->logout();
        $this->masuk($u)->assertSessionMissing('ingatkan_profil');
        $this->get(route('umkm.dashboard'))->assertDontSee('Langkah pertama: lengkapi Profil UMKM');
    }

    public function test_profile_explains_inventory_methods_when_module_applies(): void
    {
        $u = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true], 'L3');

        $this->ke($u, route('umkm.profile'))->assertOk()
            ->assertSee('Cara Mencatat Persediaan Barang')
            ->assertSee('Periodik')->assertSee('Perpetual')
            ->assertSee('Rata-rata (Average)')->assertSee('FIFO')->assertSee('LIFO')
            ->assertSee('Disarankan');
    }

    public function test_service_without_inventory_does_not_see_inventory_section(): void
    {
        $u = $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => false, 'melakukan_produksi' => false], 'L3');

        $this->ke($u, route('umkm.profile'))->assertOk()->assertDontSee('Cara Mencatat Persediaan Barang');
    }
}

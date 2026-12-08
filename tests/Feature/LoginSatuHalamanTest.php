<?php

namespace Tests\Feature;

use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One login page for admin and UMKM: the tab only picks the look,
 * the account's user_group decides the dashboard.
 */
class LoginSatuHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Evi Susiana', 'email' => 'evi@example.test',
            'password' => 'rahasia123', 'user_group' => 'admin',
        ]);
    }

    private function umkm(string $status = 'aktif'): User
    {
        $user = User::create([
            'name' => 'Suciati', 'email' => 'suciati@example.test',
            'password' => 'rahasia123', 'user_group' => 'pelakuusaha',
        ]);
        Umkm::create(['kode_umkm' => 'UM00001', 'user_id' => $user->id, 'status' => $status]);

        return $user;
    }

    public function test_login_page_opens_on_umkm_tab_and_offers_both_roles(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-peran="umkm"', false)
            ->assertSee('Akses UMKM')->assertSee('Akses Admin')->assertSee('Masuk ke Akun')
            ->assertSee('Admin')
            ->assertSee('Portal UMKM Binaan')
            ->assertSee('Panel KADIN')
            ->assertSee(route('login.process'), false);
    }

    public function test_admin_tab_can_be_opened_from_the_address(): void
    {
        $this->get('/login?peran=admin')->assertOk()->assertSee('data-peran="admin"', false);
        $this->get('/login?peran=lain')->assertOk()->assertSee('data-peran="umkm"', false);
    }

    public function test_old_addresses_open_the_matching_tab(): void
    {
        $this->get('/umkm/login')->assertRedirect(route('login'));
        $this->get('/admin/login')->assertRedirect(route('login', ['peran' => 'admin']));
    }

    public function test_admin_lands_on_admin_dashboard_whatever_the_tab(): void
    {
        $this->admin();

        $this->post('/login', ['email' => 'evi@example.test', 'password' => 'rahasia123', 'peran' => 'umkm'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_umkm_lands_on_umkm_dashboard_whatever_the_tab(): void
    {
        $this->umkm();

        $this->post('/login', ['email' => 'suciati@example.test', 'password' => 'rahasia123', 'peran' => 'admin'])
            ->assertRedirect(route('umkm.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_failed_login_returns_to_the_same_tab(): void
    {
        $this->admin();

        $this->from('/login?peran=admin')
            ->post('/login', ['email' => 'evi@example.test', 'password' => 'salah-sandi', 'peran' => 'admin'])
            ->assertRedirect('/login?peran=admin')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        // The tab also survives a page refresh after the error, from the old input.
        $this->get('/login')->assertSee('data-peran="admin"', false);
        $this->assertGuest();
    }

    public function test_logout_returns_to_the_tab_of_the_role(): void
    {
        $this->actingAs($this->admin())->post('/logout')
            ->assertRedirect(route('login', ['peran' => 'admin']));

        $this->actingAs($this->umkm())->post('/logout')->assertRedirect(route('login'));
    }

    public function test_inactive_umkm_still_rejected_with_message_on_the_page(): void
    {
        $this->umkm('nonaktif');

        $this->followingRedirects()->from('/login')
            ->post('/login', ['email' => 'suciati@example.test', 'password' => 'rahasia123'])
            ->assertSee('Akun Anda sedang nonaktif. Hubungi Admin KADIN.');
        $this->assertGuest();
    }

    public function test_signed_in_user_opening_login_goes_to_own_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/login')->assertRedirect(route('admin.dashboard'));
    }
}

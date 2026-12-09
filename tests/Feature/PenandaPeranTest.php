<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner request 2026-12-09: the dashboard greeting shows which kind of account is signed in
 * (role icon before "Halo"),
 * so a UMKM account and a KADIN admin account are easy to tell apart.
 */
class PenandaPeranTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    public function test_umkm_pages_show_the_umkm_chip(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Peran'], 'L1');

        $this->sebagai($u)->get(route('umkm.dashboard'))->assertOk()
            ->assertSee('mn-peran-umkm', false)
            ->assertDontSee('mn-peran-kadin', false);
    }

    public function test_admin_pages_show_the_kadin_chip(): void
    {
        $admin = $this->buatAdminK3();

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('mn-peran-kadin', false)
            ->assertDontSee('mn-peran-umkm', false);
    }

    public function test_admin_account_menu_opens_password_change_not_umkm_profile(): void
    {
        $admin = $this->buatAdminK3();

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('href="' . route('password.change') . '"', false)
            ->assertDontSee('href="' . route('umkm.profile') . '"', false);

        $this->sebagai($admin)->get(route('password.change'))->assertOk()
            ->assertDontSee('Profil UMKM')
            ->assertSee(e(route('admin.dashboard')), false);
    }
}

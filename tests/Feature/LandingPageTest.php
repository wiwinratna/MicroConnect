<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Landing page follows the current system (2026-12-15): self registration, levels, mentoring. */
class LandingPageTest extends TestCase
{
    public function test_visitor_can_reach_registration_status_and_login(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSee('href="' . route('register') . '"', false)
            ->assertSee('href="' . route('register.status') . '"', false)
            ->assertSee('href="' . route('login') . '"', false);
    }

    public function test_current_features_and_levels_are_listed(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSeeInOrder(['Penilaian Kesiapan Usaha', 'Menu Barang dan Jasa', 'Penilaian Ulang', 'Pendampingan'])
            ->assertSeeInOrder(['Level 1', 'Dasar', 'Level 2', 'Berkembang', 'Level 3', 'Lanjut', 'Neraca'])
            ->assertSee('Level ditetapkan Admin KADIN');
    }

    public function test_promo_video_is_in_the_hero_and_dashboard_picture_in_about(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSeeInOrder(['id="home"', 'promo-hero.mp4', 'id="about"', 'dashboard-preview.jpg', 'id="masalah"'], false);
    }

    public function test_outdated_claims_are_gone(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertDontSee('TOGAF')
            ->assertDontSee('cloud')
            ->assertDontSee('Kuesioner menentukan level');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner request 2026-11-30: the UMKM dashboard opens on the current month so
 * far (was the last 7 days), and dates use the Indonesian date picker.
 */
class DashboardRentangBawaanTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->travelTo('2026-11-20 10:00:00');
    }

    public function test_default_range_is_the_current_month_so_far(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard')->assertOk()
            ->assertViewHas('daterange', '2026-11-01 sampai 2026-11-20')
            ->assertViewHas('labelRentang', '01 Nov - 20 Nov 2026');
    }

    public function test_range_accepts_the_indonesian_and_the_old_separator(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard?daterange=2026-11-05%20sampai%202026-11-10')->assertOk()
            ->assertViewHas('daterange', '2026-11-05 sampai 2026-11-10');
        $this->ke($u, '/umkm/dashboard?daterange=2026-11-05%20to%202026-11-10')->assertOk()
            ->assertViewHas('daterange', '2026-11-05 sampai 2026-11-10');
    }

    public function test_single_day_range_still_works(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard?daterange=2026-11-07')->assertOk()
            ->assertViewHas('daterange', '2026-11-07 sampai 2026-11-07');
    }

    public function test_filter_form_uses_start_and_end_date_fields(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard')->assertOk()
            ->assertSee('name="tanggal_mulai"', false)
            ->assertSee('name="tanggal_akhir"', false);

        $this->ke($u, '/umkm/dashboard?tanggal_mulai=2026-11-05&tanggal_akhir=2026-11-10')->assertOk()
            ->assertViewHas('daterange', '2026-11-05 sampai 2026-11-10');

        // Swapped dates are put back in order, as on the KADIN dashboard.
        $this->ke($u, '/umkm/dashboard?tanggal_mulai=2026-11-10&tanggal_akhir=2026-11-05')->assertOk()
            ->assertViewHas('daterange', '2026-11-05 sampai 2026-11-10');
    }

    public function test_layouts_load_the_indonesian_date_picker(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Uji'], 'L2');

        $this->ke($u, '/umkm/dashboard')->assertSee('js/tanggal-id.js', false);
        $this->assertFileExists(public_path('js/tanggal-id.js'));
    }
}

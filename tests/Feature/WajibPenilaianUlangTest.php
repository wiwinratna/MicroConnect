<?php

namespace Tests\Feature;

use App\Models\PeriodePenilaian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/**
 * While a reassessment period is open, an active UMKM must fill it before using other
 * menus; Admin is reminded to open the yearly period (owner decision 2026-11-28).
 */
class WajibPenilaianUlangTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
    }

    public function test_umkm_is_sent_to_reassessment_while_period_is_open(): void
    {
        $u = $this->umkmAktif();
        $this->buatPenilaianLama($u, 'bbbb', 'L2');
        $this->buatPeriode();

        foreach (['/umkm/dashboard', '/umkm/profile', '/umkm/laporan'] as $url) {
            $this->ke($u, $url)->assertRedirect(route('umkm.penilaian-ulang.index'))->assertSessionHas('warning');
        }

        $this->ke($u, route('umkm.penilaian-ulang.index'))->assertOk()->assertSee('Isi penilaian ulang untuk membuka menu lainnya');
        $this->ke($u, route('umkm.notifikasi.index'))->assertOk();
    }

    public function test_menus_open_again_after_submitting(): void
    {
        $u = $this->umkmAktif();
        $this->buatPenilaianLama($u, 'bbbb', 'L2');
        $this->buatPeriode();

        $this->kirimUlang($u, 'bbbb')->assertSessionHasNoErrors();

        $this->ke($u, '/umkm/dashboard')->assertOk();
        $this->assertSame('L2', $u->umkm->fresh()->level->kode); // level never changes automatically (BR-01)
    }

    public function test_no_redirect_without_open_period(): void
    {
        $u = $this->umkmAktif();
        $this->buatPeriode(['status' => 'ditutup']);
        $this->buatPeriode(['nama' => 'Belum mulai', 'tanggal_mulai' => now()->addDays(3)->toDateString(), 'tanggal_selesai' => now()->addDays(10)->toDateString()]);

        $this->ke($u, '/umkm/dashboard')->assertOk();
    }

    public function test_umkm_assessed_after_period_start_is_not_asked_again(): void
    {
        $u = $this->umkmAktif();
        $this->buatPeriode(['tanggal_mulai' => now()->subDays(5)->toDateString()]);

        // Approved during the period: initial assessment is newer than the period start.
        $lama = $this->buatPenilaianLama($u, 'aaaa', 'L1');
        $lama->forceFill(['tanggal_penilaian' => now()->subDay()->toDateString()])->save();

        $this->ke($u, '/umkm/dashboard')->assertOk();
    }

    public function test_admin_is_reminded_when_this_year_has_no_period(): void
    {
        $admin = $this->buatAdminK3();
        Carbon::setTestNow(now()->setDate(2027, 1, 10));

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Periode penilaian ulang 2027 belum dibuka');

        $this->buatPeriode(['tanggal_mulai' => '2027-01-05', 'tanggal_selesai' => '2027-01-31']);

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Periode penilaian ulang 2027 belum dibuka');

        Carbon::setTestNow();
        $this->assertSame(1, PeriodePenilaian::count());
    }
}

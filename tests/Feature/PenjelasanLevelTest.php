<?php

namespace Tests\Feature;

use App\Models\PenilaianLevel;
use App\Models\User;
use App\Services\UbahLevelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPenilaianUlang;
use Tests\TestCase;

/** The result says what the level is for, what changed in the reports, and what to do next. */
class PenjelasanLevelTest extends TestCase
{
    use RefreshDatabase, SiapkanPenilaianUlang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK4b();
        $this->buatPeriode();
    }

    /** @return array{0: User, 1: PenilaianLevel} */
    private function ditinjau(string $dari, string $huruf, ?string $ke, array $umkm = []): array
    {
        $user = $this->umkmAktif($umkm + ['rumpun' => 'perdagangan', 'memiliki_persediaan' => true], $dari);
        $this->kirimUlang($user, $huruf);
        $n = $this->ulangDari($user);

        if ($ke) {
            $this->sebagai($this->buatAdminK3())->post(route('admin.penilaian-ulang.tetapkan', $n->id), [
                'level_akhir_id' => $this->levelKode($ke)->id, 'alasan' => 'uji',
            ])->assertSessionHasNoErrors();
        }

        return [$user, $n->fresh()];
    }

    private function hasil(User $user)
    {
        return $this->ke($user, route('umkm.penilaian.index'))->assertOk();
    }

    public function test_level_up_lists_the_new_reports(): void
    {
        [$user] = $this->ditinjau('L1', 'bbbb', 'L2');

        $this->hasil($user)
            ->assertSee('Naik dari Dasar')
            ->assertSee(': Tahu untung rugi, stok, dan piutang')
            ->assertSeeInOrder(['Laporan Baru', ': Buku Besar, Laba Rugi, Kartu Stok, Laporan Piutang'])
            ->assertDontSee('Tidak Tampil');
    }

    public function test_level_down_lists_hidden_reports_and_says_data_is_kept(): void
    {
        [$user] = $this->ditinjau('L3', 'bbbb', 'L2');

        $this->hasil($user)
            ->assertSee('Turun dari Lanjut')
            ->assertSee(': Perubahan Modal, Neraca, Arus Kas, CaLK (data tetap tersimpan)')
            ->assertDontSee('Laporan Baru');
    }

    public function test_same_level_says_reports_do_not_change(): void
    {
        [$user] = $this->ditinjau('L2', 'bbbb', 'L2');

        $this->hasil($user)->assertSee('Tetap')->assertSee(': Tidak berubah');
    }

    public function test_business_without_stock_is_not_promised_stock_reports(): void
    {
        [$user] = $this->ditinjau('L1', 'bbbb', 'L2', ['rumpun' => 'jasa', 'memiliki_persediaan' => false]);

        $this->hasil($user)->assertSee(': Tahu untung rugi dan piutang')->assertDontSee('Kartu Stok,');
    }

    public function test_waiting_for_admin_shows_no_change_yet(): void
    {
        [$user] = $this->ditinjau('L1', 'bbbb', null);

        $this->hasil($user)
            ->assertSee(': Menunggu tinjauan Admin')
            ->assertSee(': Tahu uang masuk, uang keluar, dan sisa kas')
            ->assertDontSee('Naik dari');
    }

    public function test_manual_level_change_afterwards_hides_the_old_direction(): void
    {
        [$user] = $this->ditinjau('L1', 'bbbb', 'L2');
        app(UbahLevelService::class)->ubah($user->umkm->id, $this->levelKode('L3')->id, 'uji', $this->buatAdminLain());

        $this->hasil($user)->assertSee(': Tahu harta, utang, dan modal usaha')->assertDontSee('Naik dari Dasar');
    }

    public function test_admin_reads_the_same_explanation_before_and_after_deciding(): void
    {
        [, $n] = $this->ditinjau('L1', 'bbbb', null);
        $admin = $this->buatAdminK3();
        $url = route('admin.penilaian-ulang.show', $n->id);

        $this->ke($admin, $url)->assertOk()
            ->assertSee('Informasi untuk UMKM')
            ->assertSee('Naik dari Dasar')
            ->assertSee(': Buku Besar, Laba Rugi, Kartu Stok, Laporan Piutang');

        $this->sebagai($admin)->post(route('admin.penilaian-ulang.tetapkan', $n->id), [
            'level_akhir_id' => $this->levelKode('L2')->id,
        ]);

        $this->ke($admin, $url)->assertOk()->assertSee('Naik dari Dasar')->assertSee('Langkah UMKM');
    }

    private function buatAdminLain(): User
    {
        return User::where('user_group', 'admin')->firstOrFail();
    }
}

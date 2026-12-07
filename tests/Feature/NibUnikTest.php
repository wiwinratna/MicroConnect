<?php

namespace Tests\Feature;

use App\Models\PengajuanPendaftaran;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanPengajuan;
use Tests\TestCase;

/** One NIB belongs to one business: registration and approval reject a NIB already in use. */
class NibUnikTest extends TestCase
{
    use RefreshDatabase, SiapkanPengajuan;

    private const NIB = '1234567890123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK2();
    }

    private function umkmDenganNib(string $nib, string $kode = 'UM00099'): Umkm
    {
        $u = User::create([
            'name' => 'Pemilik Lama', 'email' => $kode . '@example.test',
            'password' => 'rahasia123', 'user_group' => 'pelakuusaha',
        ]);

        return Umkm::create(['kode_umkm' => $kode, 'user_id' => $u->id, 'nib' => $nib]);
    }

    public function test_registration_rejects_nib_of_existing_umkm(): void
    {
        $this->umkmDenganNib(self::NIB);

        $this->post('/register', $this->payload(['nib' => self::NIB]))
            ->assertSessionHasErrors(['nib' => 'NIB ini sudah terdaftar pada UMKM lain.']);
        $this->assertSame(0, PengajuanPendaftaran::count());
    }

    public function test_registration_rejects_nib_of_waiting_submission(): void
    {
        $this->ajukan(['nib' => self::NIB]);

        $this->post('/register', $this->payload([
            'nib' => self::NIB, 'email' => 'lain@example.test', 'no_wa' => '081299999999',
        ]))->assertSessionHasErrors('nib');
        $this->assertSame(1, PengajuanPendaftaran::count());
    }

    public function test_same_nib_may_resubmit_after_rejection(): void
    {
        $lama = $this->ajukan(['nib' => self::NIB]);
        $this->actingAs($this->buatAdmin())
            ->post(route('admin.pengajuan.tolak', $lama->id), ['alasan_penolakan' => 'Alamat fiktif']);
        auth()->logout();

        $this->post('/register', $this->payload(['nib' => self::NIB]))
            ->assertRedirect(route('register.selesai'));
        $this->assertSame(2, PengajuanPendaftaran::count());
    }

    public function test_empty_nib_is_still_allowed_for_many_businesses(): void
    {
        $this->umkmDenganNib('');

        $this->post('/register', $this->payload(['nib' => '']))->assertRedirect(route('register.selesai'));
    }

    public function test_approval_is_refused_when_nib_was_taken_meanwhile(): void
    {
        $p = $this->ajukan(['nib' => self::NIB]);
        $this->umkmDenganNib(self::NIB);

        $this->setujui($p, $this->level('L1'))->assertSessionHas('error');

        $this->assertSame('menunggu', $p->fresh()->status);
        $this->assertSame(1, Umkm::where('nib', self::NIB)->count());
    }
}

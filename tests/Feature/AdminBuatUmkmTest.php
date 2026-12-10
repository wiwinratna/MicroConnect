<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\PenilaianLevel;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\DataPendaftaran;
use Tests\TestCase;

/** Admin menambah UMKM: jenis produk, kategori, kuesioner, level, dan sandi awal. */
class AdminBuatUmkmTest extends TestCase
{
    use RefreshDatabase, DataPendaftaran;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedK1();
        Mail::fake();
        config(['minect.initial_password' => 'sandi-uji-123', 'minect.force_change_initial_password' => false]);
        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin.buat@example.test', 'password' => 'rahasia123', 'user_group' => 'admin',
        ]);
    }

    private function data(array $ubah = [], string $huruf = 'aabc'): array
    {
        return $ubah + [
            'name' => 'Pemilik Baru', 'email' => 'baru@example.test', 'nama_usaha' => 'Bengkel Baru',
            'no_whatsapp' => '081299998888', 'alamat' => 'Jl. Uji No. 1, Bengkalis', 'rumpun' => 'jasa', 'jenis_usaha_id' => $this->jenisId('Jasa perorangan'), 'punya_persediaan' => '1',
            'jawaban' => $this->jawab($huruf), 'level_id' => '', 'persetujuan_data_pribadi' => '1',
        ];
    }

    private function kirim(array $data)
    {
        return $this->actingAs($this->admin)->post(route('admin.umkm.store'), $data);
    }

    private function level(string $kode): int
    {
        return (int) DB::table('umkm_level')->where('kode', $kode)->value('id');
    }

    public function test_form_shows_business_type_and_questions(): void
    {
        $this->actingAs($this->admin)->get(route('admin.umkm.create'))->assertOk()
            ->assertSee('Jenis produk')->assertSee('Kategori usaha')->assertSee('Kuesioner')
            ->assertSee('Email usaha (dipakai untuk masuk)')->assertSee('Nomor WhatsApp usaha');
    }

    public function test_creates_umkm_with_profile_recommended_level_and_history(): void
    {
        $this->kirim($this->data())->assertRedirect(route('admin.umkm.index'))->assertSessionHasNoErrors();

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $umkm = Umkm::where('user_id', $user->id)->firstOrFail();

        $this->assertTrue(Hash::check('sandi-uji-123', $user->password));
        $this->assertFalse((bool) $user->must_change_password);
        $this->assertSame('jasa', $umkm->rumpun);
        $this->assertSame('Jasa perorangan', $umkm->jenis_usaha);
        $this->assertTrue((bool) $umkm->memiliki_persediaan);
        $this->assertFalse((bool) $umkm->melakukan_produksi);
        $this->assertTrue((bool) $umkm->persetujuan_data_pribadi);
        $this->assertSame($this->level('L2'), $umkm->level_id);
        $this->assertGreaterThan(0, DB::table('coa')->where('umkm_id', $umkm->id)->count());

        $n = PenilaianLevel::with('detail')->where('umkm_id', $umkm->id)->firstOrFail();
        $this->assertSame(['awal', 7, $this->level('L2'), $this->level('L2')],
            [$n->jenis, $n->total_skor, $n->level_rekomendasi_id, $n->level_akhir_id]);
        $this->assertCount(4, $n->detail);

        $this->assertSame(1, DB::table('log_audit')->where('aksi', 'umkm.buat')->where('entitas_id', $umkm->id)->count());
        $this->assertTrue(Notifikasi::where('umkm_id', $umkm->id)->where('jenis', 'akun_aktif')->exists());
    }

    public function test_force_change_switch_is_respected(): void
    {
        config(['minect.force_change_initial_password' => true]);

        $this->kirim($this->data())->assertSessionHasNoErrors();

        $this->assertTrue((bool) User::where('email', 'baru@example.test')->value('must_change_password'));
    }

    public function test_different_level_needs_reason(): void
    {
        $this->kirim($this->data(['level_id' => $this->level('L3')]))->assertSessionHasErrors('alasan');
        $this->assertSame(0, Umkm::count());

        $this->kirim($this->data(['level_id' => $this->level('L3'), 'alasan' => 'Omzet nyata lebih besar']))
            ->assertSessionHasNoErrors();

        $this->assertSame($this->level('L3'), Umkm::firstOrFail()->level_id);
        $this->assertSame('Omzet nyata lebih besar', PenilaianLevel::firstOrFail()->alasan_penetapan);
    }

    public function test_incomplete_or_mismatched_input_saves_nothing(): void
    {
        $this->kirim($this->data(['rumpun' => null]))->assertSessionHasErrors('rumpun');
        $this->kirim($this->data(['rumpun' => 'barang', 'mengolah_bahan' => '1']))->assertSessionHasErrors('jenis_usaha_id');
        $this->kirim($this->data(['punya_persediaan' => null]))->assertSessionHasErrors('punya_persediaan');
        $this->kirim($this->data(['jawaban' => []]))->assertSessionHasErrors();
        $this->kirim($this->data(['persetujuan_data_pribadi' => null]))->assertSessionHasErrors('persetujuan_data_pribadi');
        $this->kirim($this->data(['nama_usaha' => '']))->assertSessionHasErrors('nama_usaha');

        $this->assertSame(0, Umkm::count());
        $this->assertSame(1, User::count());
    }

    public function test_missing_initial_password_is_reported(): void
    {
        config(['minect.initial_password' => null]);

        $this->kirim($this->data())->assertSessionHasErrors('email');

        $this->assertSame(0, Umkm::count());
    }

    public function test_whatsapp_is_normalised_and_saved_to_account_too(): void
    {
        $this->kirim($this->data(['no_whatsapp' => '0812-1111-2222']))->assertSessionHasNoErrors();

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame('6281211112222', $user->no_wa);
        $this->assertSame('6281211112222', $user->umkm->no_whatsapp);
    }

    public function test_whatsapp_used_by_other_account_or_waiting_submission_is_rejected(): void
    {
        User::create(['name' => 'Lain', 'email' => 'lain@example.test', 'password' => 'rahasia123',
            'user_group' => 'pelakuusaha', 'no_wa' => '6281211112222']);
        DB::table('pengajuan_pendaftaran')->insert([
            'nama_pemilik' => 'Calon', 'email' => 'calon@example.test', 'no_wa' => '6281233334444',
            'nama_usaha' => 'Calon Usaha', 'alamat' => 'Jl. Uji', 'status' => 'menunggu', 'rumpun' => 'jasa',
            'jenis_usaha_id' => $this->jenisId('Jasa perorangan'),
            'memiliki_persediaan' => false, 'melakukan_produksi' => false, 'persetujuan_data_pribadi' => true,
            'tanggal_pengajuan' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->kirim($this->data(['no_whatsapp' => '081211112222']))
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp ini sudah dipakai akun lain.']);
        $this->kirim($this->data(['no_whatsapp' => '+62 812 3333 4444']))->assertSessionHasErrors(
            ['no_whatsapp' => 'Nomor WhatsApp ini sudah dipakai pendaftaran lain yang sedang menunggu verifikasi.']
        );
        $this->kirim($this->data(['no_whatsapp' => '12']))->assertSessionHasErrors('no_whatsapp');
        $this->assertSame(0, Umkm::count());
    }

    public function test_whatsapp_is_required_like_self_registration(): void
    {
        $this->kirim($this->data(['no_whatsapp' => '']))
            ->assertSessionHasErrors(['no_whatsapp' => 'Nomor WhatsApp wajib diisi.']);

        $this->assertSame(0, Umkm::count());
    }

    public function test_nib_and_address_follow_self_registration(): void
    {
        $this->kirim($this->data(['nib' => '12345']))
            ->assertSessionHasErrors(['nib' => 'NIB harus berisi 13 angka. Kosongkan bila belum punya.']);
        $this->kirim($this->data(['nib' => 'NIB-ABC-123']))->assertSessionHasErrors('nib');
        $this->kirim($this->data(['alamat' => '']))
            ->assertSessionHasErrors(['alamat' => 'Alamat wajib diisi.']);
        $this->assertSame(0, Umkm::count());

        $this->kirim($this->data(['nib' => '1234567890123']))->assertSessionHasNoErrors();
        $this->assertSame('1234567890123', Umkm::firstOrFail()->nib);
    }

    public function test_email_of_waiting_submission_is_rejected(): void
    {
        DB::table('pengajuan_pendaftaran')->insert([
            'nama_pemilik' => 'Calon', 'email' => 'baru@example.test', 'no_wa' => '6281255556666',
            'nama_usaha' => 'Calon Usaha', 'alamat' => 'Jl. Uji', 'status' => 'menunggu', 'rumpun' => 'jasa',
            'jenis_usaha_id' => $this->jenisId('Jasa perorangan'),
            'memiliki_persediaan' => false, 'melakukan_produksi' => false, 'persetujuan_data_pribadi' => true,
            'tanggal_pengajuan' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->kirim($this->data())->assertSessionHasErrors(
            ['email' => 'Email ini sudah dipakai akun yang ada atau pendaftaran yang sedang menunggu.']
        );
        $this->assertSame(0, Umkm::count());

        // A rejected submission frees the email again, as in self-registration.
        DB::table('pengajuan_pendaftaran')->update(['status' => 'ditolak']);
        $this->kirim($this->data())->assertSessionHasNoErrors();
        $this->assertSame(1, Umkm::count());
    }
}

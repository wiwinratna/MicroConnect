<?php

namespace Tests\Feature;

use App\Models\JenisUsaha;
use App\Models\PengajuanPendaftaran;
use App\Models\RumpunUsaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanModul;
use Tests\Concerns\SiapkanPengajuan;
use Tests\TestCase;

/**
 * Business types are data (rumpun_usaha): seed data is barang and jasa only, Admin can
 * add a new type that copies module rules, and forms follow each type's settings.
 */
class JenisUsahaDinamisTest extends TestCase
{
    use RefreshDatabase, SiapkanPengajuan, SiapkanModul {
        SiapkanPengajuan::seedK1 insteadof SiapkanModul;
        SiapkanPengajuan::jawab insteadof SiapkanModul;
        SiapkanPengajuan::jenisId insteadof SiapkanModul;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK2();
    }

    private function tambahJenis(array $ubah = [])
    {
        return $this->sebagai($this->buatAdminK3())->post(route('admin.jenis-usaha.store'), array_merge([
            'nama' => 'Manufaktur', 'deskripsi' => 'Pabrik kecil',
            'persediaan' => 'selalu', 'produksi' => 'tanya', 'salin_dari' => 'barang',
        ], $ubah));
    }

    /** Registration is for guests only. */
    private function sebagaiTamu(): void
    {
        auth()->logout();
    }

    public function test_seed_data_is_only_barang_and_jasa(): void
    {
        $this->assertSame(['barang', 'jasa'], RumpunUsaha::urut()->pluck('kode')->all());
        $this->assertSame('selalu', RumpunUsaha::where('kode', 'barang')->value('persediaan'));
        $this->assertSame('tidak', RumpunUsaha::where('kode', 'jasa')->value('produksi'));
    }

    public function test_admin_page_lists_types_under_module_management(): void
    {
        $this->sebagai($this->buatAdminK3())->get(route('admin.jenis-usaha.index'))
            ->assertOk()->assertSee('Manajemen Modul')->assertSee('Barang')->assertSee('Jasa')
            ->assertSee('Aturan Modul')->assertSee('Laporan per Level');
    }

    public function test_admin_adds_type_and_module_rules_are_copied(): void
    {
        $this->tambahJenis()->assertRedirect(route('admin.jenis-usaha.index'))->assertSessionHas('success');

        $baru = RumpunUsaha::where('kode', 'manufaktur')->firstOrFail();
        $this->assertTrue($baru->aktif);

        $jumlahBarang = DB::table('aturan_modul')->where('rumpun', 'barang')->count();
        $this->assertGreaterThan(0, $jumlahBarang);
        $this->assertSame($jumlahBarang, DB::table('aturan_modul')->where('rumpun', 'manufaktur')->count());
        $this->assertDatabaseHas('log_audit', ['aksi' => 'rumpun_usaha.buat', 'entitas_id' => $baru->id]);

        // The new type gets its own column on the module rules tab.
        $this->get(route('admin.aturan-modul.index'))->assertOk()->assertSee('Jenis manufaktur');
    }

    public function test_duplicate_or_empty_name_is_rejected(): void
    {
        $this->tambahJenis(['nama' => 'Barang'])->assertSessionHasErrors('nama');
        $this->tambahJenis(['nama' => ''])->assertSessionHasErrors('nama');
        $this->assertSame(2, RumpunUsaha::count());
    }

    public function test_registration_accepts_new_type_and_fills_flags_from_its_settings(): void
    {
        $this->tambahJenis();
        $kategori = JenisUsaha::create(['nama' => 'Konveksi', 'rumpun_bawaan' => 'manufaktur', 'aktif' => true]);
        $this->sebagaiTamu();

        $this->get('/register')->assertOk()->assertSee('Manufaktur')->assertSee('Pabrik kecil');

        $p = $this->ajukan(['rumpun' => 'manufaktur', 'jenis_usaha_id' => $kategori->id, 'mengolah_bahan' => '0']);

        $this->assertSame('manufaktur', $p->rumpun);
        $this->assertTrue($p->memiliki_persediaan); // persediaan = selalu
        $this->assertFalse($p->melakukan_produksi); // asked, answered no
    }

    public function test_question_required_when_type_asks_it(): void
    {
        $this->tambahJenis();
        $kategori = JenisUsaha::create(['nama' => 'Konveksi', 'rumpun_bawaan' => 'manufaktur', 'aktif' => true]);
        $this->sebagaiTamu();

        $this->post('/register', $this->payload(['rumpun' => 'manufaktur', 'jenis_usaha_id' => $kategori->id, 'mengolah_bahan' => null]))
            ->assertSessionHasErrors('mengolah_bahan');
        $this->assertSame(0, PengajuanPendaftaran::count());
    }

    public function test_category_of_other_type_is_rejected_for_new_type(): void
    {
        $this->tambahJenis();
        $this->sebagaiTamu();

        $this->post('/register', $this->payload(['rumpun' => 'manufaktur', 'jenis_usaha_id' => $this->jenisId('Jasa perorangan')]))
            ->assertSessionHasErrors('jenis_usaha_id');
    }

    public function test_inactive_type_cannot_be_chosen_and_last_active_type_stays(): void
    {
        $admin = $this->buatAdminK3();
        $jasa = RumpunUsaha::where('kode', 'jasa')->first();

        $this->sebagai($admin)->patch(route('admin.jenis-usaha.status', $jasa->id))->assertSessionHas('success');
        $this->assertFalse($jasa->fresh()->aktif);

        $this->sebagaiTamu();
        $this->post('/register', $this->payload(['rumpun' => 'jasa', 'jenis_usaha_id' => $this->jenisId('Jasa perorangan'), 'punya_persediaan' => '0']))
            ->assertSessionHasErrors('rumpun');

        $barang = RumpunUsaha::where('kode', 'barang')->first();
        $this->sebagai($admin)->patch(route('admin.jenis-usaha.status', $barang->id))->assertSessionHas('error');
        $this->assertTrue($barang->fresh()->aktif);
    }

    public function test_admin_can_edit_type_settings(): void
    {
        $jasa = RumpunUsaha::where('kode', 'jasa')->first();

        $this->sebagai($this->buatAdminK3())->put(route('admin.jenis-usaha.update', $jasa->id), [
            'nama' => 'Jasa', 'deskripsi' => 'Layanan', 'persediaan' => 'tanya', 'produksi' => 'tanya',
        ])->assertSessionHas('success');

        $this->assertSame('tanya', $jasa->fresh()->produksi);

        // The success message is shown as a small notification (toast), as plain text.
        $this->get(route('admin.jenis-usaha.index'))->assertOk()
            ->assertSee('titleText: "Jenis usaha disimpan."', false);
    }

    public function test_validation_error_is_shown_as_toast(): void
    {
        $this->sebagai($this->buatAdminK3())->from(route('admin.jenis-usaha.index'))
            ->post(route('admin.jenis-usaha.store'), ['nama' => '', 'persediaan' => 'tanya', 'produksi' => 'tidak', 'salin_dari' => 'barang'])
            ->assertRedirect(route('admin.jenis-usaha.index'));

        $this->get(route('admin.jenis-usaha.index'))->assertOk()
            ->assertSee('Ada isian yang perlu diperbaiki.')
            ->assertSee('Nama jenis usaha wajib diisi.');
    }

    public function test_only_admin_can_manage_types(): void
    {
        $u = $this->buatUmkm();

        $this->get(route('admin.jenis-usaha.index'))->assertRedirect(route('login'));
        $this->sebagai($u)->post(route('admin.jenis-usaha.store'), ['nama' => 'X'])->assertRedirect(route('admin.login'));
        $this->assertSame(2, RumpunUsaha::count());
    }

    /** Field supervisor guidance 2026-12-10: the barang/jasa choice is labelled "Jenis usaha" again. */
    public function test_business_type_is_labelled_jenis_usaha_not_jenis_produk(): void
    {
        $this->sebagaiTamu();
        $this->get(route('register'))->assertOk()->assertSee('Jenis usaha')->assertDontSee('Jenis produk');

        $this->sebagai($this->buatAdminK3())->get(route('admin.jenis-usaha.index'))
            ->assertOk()->assertSee('Jenis Usaha')->assertDontSee('Jenis produk')->assertDontSee('Jenis Produk');
    }
}

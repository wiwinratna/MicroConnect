<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Two-way in-app notifications (owner decision 2026-12-24): activity of one side reaches the
 * other side's inbox, and the bell counts what has not been read.
 */
class NotifikasiDuaArahTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function buatTiket($user): Ticket
    {
        $this->sebagai($user)->post(route('umkm.tickets.store'), [
            'kategori' => 'Lainnya', 'judul' => 'Stok tidak sesuai', 'message' => 'Mohon bantuannya.',
        ])->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_new_ticket_reaches_kadin_and_the_bell_counts_it_until_read(): void
    {
        $umkm = $this->buatUmkm(['nama_usaha' => 'Toko Uji']);
        $tiket = $this->buatTiket($umkm);
        $admin = $this->buatAdminK3();

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Notifikasi, 1 belum dibaca', false);

        $this->get(route('admin.notifikasi.index'))->assertOk()
            ->assertSee('Toko Uji membuat tiket: Stok tidak sesuai')
            ->assertSee(route('admin.tickets.show', $tiket->id), false);

        $this->get(route('admin.dashboard'))->assertDontSee('belum dibaca', false);
        $this->assertSame(0, Notifikasi::untukKadin()->belumDibaca()->count());
    }

    public function test_reply_reaches_only_the_umkm_that_owns_the_ticket(): void
    {
        $umkm = $this->buatUmkm(['nama_usaha' => 'Toko Uji']);
        $lain = $this->buatUmkm(['nama_usaha' => 'Toko Lain']);
        $tiket = $this->buatTiket($umkm);

        $this->sebagai($this->buatAdminK3())
            ->post(route('admin.tickets.reply', $tiket), ['message' => 'Sudah kami cek.'])->assertRedirect();

        $this->assertSame(1, Notifikasi::untukUmkm($umkm->umkm->id)->where('jenis', 'tiket_dibalas')->count());
        $this->assertSame(0, Notifikasi::untukUmkm($lain->umkm->id)->count());

        $this->ke($umkm, route('umkm.notifikasi.index'))->assertOk()
            ->assertSee(route('umkm.tickets.show', $tiket->id), false)
            ->assertDontSee('membuat tiket'); // KADIN's own inbox stays with KADIN
    }

    public function test_failed_notice_does_not_block_the_activity(): void
    {
        $umkm = $this->buatUmkm();
        Notifikasi::creating(fn () => throw new \RuntimeException('gagal'));

        try {
            $this->buatTiket($umkm);
        } finally {
            Notifikasi::flushEventListeners();
        }

        $this->assertSame(1, Ticket::count());
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_list_tables_start_with_a_number_column(): void
    {
        $umkm = $this->buatUmkm([], 'L3');
        $this->buatTiket($umkm);

        $this->ke($umkm, route('umkm.tickets.index'))->assertOk()
            ->assertSeeInOrder(['<th class="kol-no">No.</th>', '<td class="kol-no">1</td>'], false);
        $this->sebagai($this->buatAdminK3())->get(route('admin.umkm.index'))->assertOk()
            ->assertSeeInOrder(['<th class="kol-no">No.</th>', '<td class="kol-no">1</td>'], false);
    }
}

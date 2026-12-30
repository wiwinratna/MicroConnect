<?php

namespace Tests\Feature;

use App\Models\Penjualan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Dashboard cards open their detail (owner request 2026-12-08): each figure card on the
 * UMKM and admin dashboards is a link, and the panels have a "see all" link.
 */
class DashboardTautanTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    public function test_umkm_figure_cards_link_to_their_details(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Tautan'], 'L2');

        $res = $this->sebagai($u)->get(route('umkm.dashboard', ['daterange' => '2026-11-01 sampai 2026-11-20']))->assertOk();

        $laporan = e(route('umkm.laporan.index', ['bulan' => '2026-11']));
        $res->assertSee('kartu-klik', false)
            ->assertSee($laporan . '#tab-ringkasan', false)
            ->assertSee($laporan . '#tab-labarugi', false)
            ->assertSee($laporan . '#tab-kas', false)
            ->assertSee('Lihat rincian Pengeluaran')
            ->assertSee('Lihat rincian Sisa kas');
        $this->assertSame(4, substr_count($res->getContent(), 'class="stretched-link"'));
    }

    public function test_recent_sale_row_opens_its_receipt(): void
    {
        $u = $this->buatUmkm(['nama_usaha' => 'Toko Struk'], 'L2');
        Penjualan::forceCreate([
            'umkm_id' => $u->umkm->id, 'kode_penjualan' => 'PJ-UJI-001', 'tanggal' => now()->toDateString(), 'total' => 25000,
        ]);

        $this->sebagai($u)->get(route('umkm.dashboard'))->assertOk()
            ->assertSee(e(route('umkm.penjualan.index', ['search' => 'PJ-UJI-001', 'lihat' => 'PJ-UJI-001'])), false);

        // The sales list filtered to that code still lists it, and its script opens the receipt.
        $this->sebagai($u)->get(route('umkm.penjualan.index', ['search' => 'PJ-UJI-001', 'lihat' => 'PJ-UJI-001']))->assertOk()
            ->assertSee('data-kode="PJ-UJI-001"', false)
            ->assertSee("get('lihat')", false);
    }

    public function test_admin_summary_cards_and_lists_link_to_details(): void
    {
        $admin = $this->buatAdminK3();
        $this->buatUmkm(['nama_usaha' => 'Toko Pantau'], 'L1');

        $this->sebagai($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee(e(route('admin.umkm.index', ['status' => 'aktif'])), false)
            ->assertSee(e(route('admin.tickets.index', ['status' => 'Open'])), false)
            ->assertSee('href="#perlu-pemantauan"', false)
            ->assertSee('id="perlu-pemantauan"', false)
            ->assertSee('tautan-nama', false);
    }
}

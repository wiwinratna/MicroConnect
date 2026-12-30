<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use App\Services\ProdukStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Cost (HPP) display in the product list (owner decision 2026-12-09): services without a
 * recipe have no cost, pure-service businesses get no cost column, ready-made goods show
 * the average cost of their stock. Display only; journals are unchanged.
 */
class ProdukHppTampilanTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function umkm(bool $persediaan): User
    {
        return $this->buatUmkm([
            'rumpun' => 'jasa', 'memiliki_persediaan' => $persediaan, 'melakukan_produksi' => false,
            'recording_method' => 'perpetual', 'inventory_method' => 'Average',
        ], 'L3');
    }

    private function produk(User $u, string $nama, string $asal): Produk
    {
        return Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P' . uniqid(), 'nama_produk' => $nama,
            'satuan' => 'pcs', 'asal' => $asal, 'harga_jual' => 10000]);
    }

    public function test_pure_service_business_has_no_cost_column(): void
    {
        $u = $this->umkm(false);
        $this->produk($u, 'Potong Rambut', 'layanan');

        $this->sebagai($u)->get(route('umkm.produk.index'))->assertOk()
            ->assertSee('Potong Rambut')
            ->assertDontSee('HPP / unit')
            ->assertDontSee('Belum ada');
    }

    public function test_ready_goods_show_average_stock_cost_and_services_show_no_cost(): void
    {
        $u = $this->umkm(true);
        $oli = $this->produk($u, 'Oli Mesin', 'dibeli');
        $this->produk($u, 'Jasa Servis', 'layanan');
        $this->produk($u, 'Busi', 'dibeli');

        $stok = app(ProdukStokService::class);
        $stok->tambah($u->umkm, $oli, 'stok_awal', '2026-11-01', 10, 5000);
        $stok->tambah($u->umkm, $oli, 'beli', '2026-11-02', 10, 7000);

        $this->assertEqualsWithDelta(6000.0, $oli->fresh()->hargaPokokStok($u->umkm), 0.001);

        $this->sebagai($u)->get(route('umkm.produk.index'))->assertOk()
            ->assertSee('HPP / unit')
            ->assertSee(rupiah(6000))
            ->assertSee('Tanpa HPP')
            ->assertSee('Belum ada'); // Busi: no stock-in yet
    }

    public function test_form_marks_the_cost_estimate_so_it_can_follow_the_origin(): void
    {
        $u = $this->umkm(true);

        $this->sebagai($u)->get(route('umkm.produk.create'))->assertOk()
            ->assertSee('js-hpp-estimasi', false);
    }
}

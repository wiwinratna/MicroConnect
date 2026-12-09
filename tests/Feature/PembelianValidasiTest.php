<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner decision 2026-12-08: a purchase must hold at least one material picked from
 * master data with quantity and price above zero. An empty or zero-value purchase
 * is rejected before anything (header, stock, journal) is saved.
 */
class PembelianValidasiTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->u = $this->buatUmkm(['rumpun' => 'barang'], 'L1');
    }

    private function bahan(): BahanBaku
    {
        return BahanBaku::create(['kode_bahan' => 'B1', 'umkm_id' => $this->u->umkm->id,
            'nama_bahan' => 'Mentimun', 'satuan' => 'kg', 'stok_awal' => 0]);
    }

    private function simpan(array $baris)
    {
        return $this->sebagai($this->u)->post(route('umkm.pembelian.store'),
            ['tanggal' => '2026-12-08', 'supplier' => 'Makmur Jaya'] + $baris);
    }

    private function assertTidakTersimpan(): void
    {
        $this->assertSame(0, Pembelian::count());
        $this->assertSame(0, JurnalUmum::where('ref_tipe', 'pembelian')->count());
    }

    public function test_purchase_without_any_material_is_rejected(): void
    {
        // The case seen in the app: name typed but never picked, so bahan_id stays empty.
        $this->simpan(['bahan_id' => [''], 'qty' => [10], 'harga_beli' => [8000]])
            ->assertSessionHasErrors('bahan_id.0');
        $this->simpan(['bahan_id' => [''], 'qty' => [''], 'harga_beli' => [0]])
            ->assertSessionHasErrors('detail');

        $this->assertTidakTersimpan();
    }

    public function test_zero_quantity_or_zero_price_is_rejected(): void
    {
        $b = $this->bahan();

        $this->simpan(['bahan_id' => [$b->id], 'qty' => [0], 'harga_beli' => [8000]])
            ->assertSessionHasErrors('qty.0');
        $this->simpan(['bahan_id' => [$b->id], 'qty' => [10], 'harga_beli' => [0]])
            ->assertSessionHasErrors('harga_beli.0');

        $this->assertTidakTersimpan();
        $this->assertEquals(0, $b->fresh()->stok_awal);
    }

    public function test_complete_purchase_is_saved_with_balanced_journal(): void
    {
        $b = $this->bahan();

        $this->simpan(['bahan_id' => [$b->id, ''], 'qty' => [10, ''], 'harga_beli' => [8000, 0]])
            ->assertSessionHasNoErrors()->assertRedirect(route('umkm.pembelian.index'));

        $p = Pembelian::sole();
        $this->assertEquals(80000, $p->total);
        $jurnal = JurnalUmum::where('ref_tipe', 'pembelian')->where('ref_id', $p->id)->get();
        $this->assertEquals(80000, $jurnal->sum('debit'));
        $this->assertEquals(80000, $jurnal->sum('kredit'));
        $this->assertEquals(10, $b->fresh()->stok_awal);
    }

    public function test_form_warns_when_master_data_is_empty_and_offers_bought_products(): void
    {
        $this->sebagai($this->u)->get(route('umkm.pembelian.create'))->assertOk()
            ->assertSee('Belum ada barang di Master Data.')
            ->assertSee('id="pembelian-tanpa-bahan"', false);

        // A bought-ready product is purchasable on the same form (owner decision 2026-12-09).
        Produk::create(['umkm_id' => $this->u->umkm->id, 'kode_produk' => 'P1', 'nama_produk' => 'Tomat',
            'satuan' => 'kg', 'asal' => 'dibeli', 'harga_jual' => 12000]);
        $this->get(route('umkm.pembelian.create'))->assertOk()
            ->assertDontSee('Belum ada barang di Master Data.')
            ->assertSee('"nama":"Tomat"', false);

        $this->bahan();
        $this->get(route('umkm.pembelian.create'))->assertOk()
            ->assertDontSee('Belum ada barang di Master Data.');
    }
}

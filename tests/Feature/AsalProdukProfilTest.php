<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Product origin follows the registration profile (owner decision 2026-12-09):
 * goods without processing sell ready goods only; goods that process mix made and ready
 * goods; services with stock mix services and ready goods; pure services have services
 * only. An incomplete profile keeps every choice (BR-14).
 */
class AsalProdukProfilTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function umkm(?string $rumpun, ?bool $persediaan, ?bool $produksi): User
    {
        return $this->buatUmkm([
            'rumpun' => $rumpun, 'memiliki_persediaan' => $persediaan, 'melakukan_produksi' => $produksi,
            'recording_method' => 'perpetual', 'inventory_method' => 'FIFO',
        ], 'L3');
    }

    public function test_allowed_origins_follow_the_profile(): void
    {
        $kasus = [
            [['barang', true, false], ['dibeli']],
            [['barang', true, true], ['dibuat', 'dibeli']],
            [['jasa', true, false], ['dibeli', 'layanan']],
            [['jasa', false, false], ['layanan']],
            [[null, null, null], ['dibuat', 'dibeli', 'layanan']],
            [['barang', true, null], ['dibuat', 'dibeli', 'layanan']],
        ];

        foreach ($kasus as [$profil, $harap]) {
            $umkm = $this->umkm(...$profil)->umkm;
            $this->assertSame($harap, Produk::asalBoleh($umkm), json_encode($profil));
        }
    }

    public function test_goods_without_processing_get_no_picker_and_save_as_ready_goods(): void
    {
        $u = $this->umkm('barang', true, false);

        $this->sebagai($u)->get(route('umkm.produk.create'))->assertOk()
            ->assertDontSee('Asal produk')
            ->assertSee('name="asal" value="dibeli"', false);

        $this->sebagai($u)->post(route('umkm.produk.store'), [
            'nama_produk' => 'Bayam', 'satuan_produk' => 'ikat', 'harga_jual' => 3000,
        ])->assertRedirect(route('umkm.produk.index'));

        $this->assertSame('dibeli', Produk::where('nama_produk', 'Bayam')->value('asal'));
    }

    public function test_origin_outside_the_profile_is_rejected(): void
    {
        $u = $this->umkm('barang', true, false);

        $this->sebagai($u)->post(route('umkm.produk.store'), [
            'nama_produk' => 'Ongkos Antar', 'harga_jual' => 5000, 'asal' => 'layanan',
        ])->assertSessionHasErrors('asal');

        $this->assertDatabaseMissing('produk', ['nama_produk' => 'Ongkos Antar']);
    }

    public function test_service_with_stock_shows_service_and_ready_goods_only(): void
    {
        $u = $this->umkm('jasa', true, false);

        $this->sebagai($u)->get(route('umkm.produk.create'))->assertOk()
            ->assertSee('value="layanan"', false)
            ->assertSee('value="dibeli"', false)
            ->assertDontSee('value="dibuat"', false);
    }

    public function test_existing_product_keeps_its_old_origin_on_edit(): void
    {
        $u = $this->umkm('barang', true, false);
        $p = Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'PX1', 'nama_produk' => 'Ongkir',
            'satuan' => 'kali', 'asal' => 'layanan', 'harga_jual' => 5000]);

        $this->sebagai($u)->put(route('umkm.produk.update', $p->id), [
            'nama_produk' => 'Ongkos Kirim', 'harga_jual' => 6000, 'asal' => 'layanan',
        ])->assertSessionHasNoErrors();

        $this->assertSame('layanan', $p->fresh()->asal);
        $this->assertSame('Ongkos Kirim', $p->fresh()->nama_produk);
    }
}

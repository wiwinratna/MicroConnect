<?php

namespace Tests\Feature;

use App\Models\Produk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Money inputs show thousands with dots while typing, right-aligned, no decimals
 * (owner decision 2026-12-09). The browser part lives in public/js/angka.js; here we
 * check the pages load it and mark their money inputs, and the server still gets digits.
 */
class AngkaRupiahTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    public function test_money_inputs_are_marked_and_the_script_is_loaded(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => false,
            'recording_method' => 'perpetual', 'inventory_method' => 'FIFO'], 'L3');
        $p = Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'PV1', 'nama_produk' => 'Velg',
            'satuan' => 'pcs', 'asal' => 'dibeli', 'harga_jual' => 450000]);

        $this->sebagai($u)->get(route('umkm.produk.stok', $p->id))->assertOk()
            ->assertSee('js/angka.js', false)
            ->assertSee('name="harga_unit" id="harga_unit" class="form-control" data-rupiah', false);

        $this->sebagai($u)->get(route('umkm.produk.create'))->assertOk()
            ->assertSee('id="harga_jual_display" class="form-control input-nominal"', false);

        // The hidden field sends plain digits, as before.
        $this->sebagai($u)->post(route('umkm.produk.stok.store', $p->id), [
            'jenis' => 'stok_awal', 'tanggal' => '2026-12-01', 'qty' => 50, 'harga_unit' => '400000',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(50, $p->fresh()->stok);
    }

    public function test_shared_script_formats_whole_rupiah_and_keeps_a_raw_value(): void
    {
        $js = file_get_contents(public_path('js/angka.js'));

        $this->assertStringContainsString("new Intl.NumberFormat('id-ID')", $js);
        $this->assertStringContainsString('Math.round(parseFloat(el.value))', $js); // 400000.00 -> 400.000
        $this->assertStringContainsString("asli.type = 'hidden'", $js);
        $this->assertStringContainsString('.input-nominal { text-align: right;', file_get_contents(public_path('css/minect-theme/forms.css')));
    }
}

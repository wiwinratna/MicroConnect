<?php

namespace Tests\Feature;

use App\Models\JurnalUmum;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Cashier receipt (owner decision 2026-12-08): the cash handed over is kept for the
 * receipt only, so Tunai / Kembali survive a refresh. Cash and revenue journals stay
 * on the item total, never on the cash handed over.
 */
class StrukKasirTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->u = $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => false], 'L1');
    }

    private function bayar(float $qty, ?int $uang): Penjualan
    {
        $p = Produk::create(['umkm_id' => $this->u->umkm->id, 'kode_produk' => 'P' . uniqid(), 'nama_produk' => 'Timun',
            'satuan' => 'kg', 'asal' => 'layanan', 'harga_jual' => 10000]);

        $this->sebagai($this->u)->post(route('umkm.etalase.checkout'), [
            'items' => json_encode([['id' => $p->id, 'qty' => $qty]]),
            'uang_dibayar' => $uang,
        ])->assertRedirect();

        return Penjualan::latest('id')->firstOrFail();
    }

    public function test_receipt_keeps_cash_and_change_after_refresh(): void
    {
        $jual = $this->bayar(1, 20000);
        $this->assertEquals(20000, (float) $jual->uang_dibayar);

        // First view right after paying, then a refresh: both show the cash and the change.
        $this->sebagai($this->u)->get(route('umkm.etalase.nota', $jual->id))->assertOk();
        $this->get(route('umkm.etalase.nota', $jual->id))->assertOk()
            ->assertSeeInOrder(['Tunai', '20.000', 'Kembali', '10.000']);
    }

    public function test_journal_uses_item_total_not_cash_handed_over(): void
    {
        $jual = $this->bayar(1, 20000);
        $j = JurnalUmum::where('ref_tipe', 'penjualan')->where('ref_id', $jual->id)->get();

        $this->assertEquals(10000, (float) $jual->total);
        $this->assertEquals(10000, (float) $j->firstWhere('kode_akun', '111')->debit);
        $this->assertEquals(10000, (float) $j->firstWhere('kode_akun', '400')->kredit);
        $this->assertEquals((float) $j->sum('debit'), (float) $j->sum('kredit'));
    }

    public function test_sale_without_cash_amount_shows_exact_payment(): void
    {
        $jual = $this->bayar(1, null);
        $this->assertNull($jual->uang_dibayar);

        $this->sebagai($this->u)->get(route('umkm.etalase.nota', $jual->id))->assertOk()
            ->assertSeeInOrder(['Tunai', '10.000', 'Kembali', 'Rp 0']);
    }

    public function test_receipt_shows_whole_quantity_without_decimals(): void
    {
        $jual = $this->bayar(15, 200000);

        $this->sebagai($this->u)->get(route('umkm.etalase.nota', $jual->id))->assertOk()
            ->assertSee('15 x 10.000')->assertDontSee('15.000 x');
    }
}

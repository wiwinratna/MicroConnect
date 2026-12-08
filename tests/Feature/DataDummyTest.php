<?php

namespace Tests\Feature;

use App\Helpers\LaporanPembelian;
use App\Helpers\ModulAccess;
use App\Models\BahanBaku;
use App\Models\JurnalUmum;
use App\Models\Produk;
use App\Models\Umkm;
use Database\Seeders\Demo\EnamUmkmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Owner decision 2026-12-09: the six dummy UMKM must follow the module rules. Only
 * businesses that process materials hold materials; trading goods and workshop parts are
 * products bought ready-made; laundry consumables are a monthly operating expense.
 */
class DataDummyTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private function umkm(string $email): Umkm
    {
        return Umkm::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
    }

    public function test_dummy_businesses_follow_module_rules_and_balance(): void
    {
        $this->siapkanK3();
        $this->buatAdminK3();
        $this->seed(EnamUmkmSeeder::class);

        foreach (Umkm::with('user')->get() as $u) {
            $this->actingAs($u->user);
            if (BahanBaku::where('umkm_id', $u->id)->exists()) {
                $this->assertTrue(ModulAccess::boleh('bahan_baku', $u), "{$u->user->email} holds materials it cannot open");
            }
            $jurnal = JurnalUmum::where('umkm_id', $u->id);
            $this->assertEquals((clone $jurnal)->sum('debit'), (clone $jurnal)->sum('kredit'), "{$u->user->email} journal not balanced");
        }

        $sembako = $this->umkm('sembakocitra@umkm.test');
        $this->assertSame(['dibeli'], Produk::where('umkm_id', $sembako->id)->distinct()->pluck('asal')->all());
        $baris = LaporanPembelian::baris($sembako->id, now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
        $this->assertCount(3, $baris);
        $this->assertTrue($baris->every(fn ($b) => $b->catatan === LaporanPembelian::KET_PRODUK));

        $laundry = $this->umkm('laundrydewi@umkm.test');
        $this->assertSame(['layanan'], Produk::where('umkm_id', $laundry->id)->distinct()->pluck('asal')->all());
        $this->assertTrue(JurnalUmum::where('umkm_id', $laundry->id)->where('kode_akun', '699')
            ->where('keterangan', 'like', '%Perlengkapan laundry%')->exists());

        $bengkel = $this->umkm('bengkelfajar@umkm.test');
        $asal = Produk::where('umkm_id', $bengkel->id)->pluck('asal', 'nama_produk');
        $this->assertSame('dibeli', $asal['Oli mesin']);
        $this->assertSame('layanan', $asal['Jasa Ganti Oli']);
        // Part and service are sold together, so each oil change takes one bottle from stock:
        // 5 opening + 3 x 20 bought - 3 x 18 sold - 5 on credit = 6.
        $this->assertEquals(6, (float) Produk::where('umkm_id', $bengkel->id)->where('nama_produk', 'Oli mesin')->value('stok'));
    }
}

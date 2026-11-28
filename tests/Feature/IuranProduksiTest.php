<?php

namespace Tests\Feature;

use App\Models\IuranBulanan;
use App\Models\IuranPeriode;
use App\Services\IuranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/** BR-15: iuran mengikuti level; sejak 2026-11-28 semua level Rp50.000. Fitur Produksi nonaktif (MVP). */
class IuranProduksiTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-26 10:00:00');
        $this->siapkanK3();
    }

    private function periode(int $nominal = 50000): IuranPeriode
    {
        return IuranPeriode::create([
            'periode' => '2026-11', 'nominal_default' => $nominal, 'jatuh_tempo' => '2026-11-30',
            'status' => 'terbit', 'created_by' => $this->buatAdminK3()->id,
        ]);
    }

    private function nominal(int $umkmId): ?float
    {
        $n = IuranBulanan::where('umkm_id', $umkmId)->where('periode', '2026-11')->value('nominal');

        return $n === null ? null : (float) $n;
    }

    public function test_bill_amount_follows_level_without_master_period(): void
    {
        foreach (['L1' => 50000.0, 'L2' => 50000.0, 'L3' => 50000.0] as $level => $harapan) {
            $u = $this->buatUmkm([], $level);

            app(IuranService::class)->getOrCreate($u->umkm->id);

            $this->assertSame($harapan, $this->nominal($u->umkm->id), $level);
        }
    }

    public function test_every_level_pays_the_same_flat_dues(): void
    {
        $nominal = $this->levelKode('L1')->newQuery()->pluck('iuran_bulanan')->map(fn ($n) => (float) $n)->unique()->values()->all();
        $this->assertSame([50000.0], $nominal);
    }

    public function test_free_level_gets_no_bill_and_no_reminder(): void
    {
        // A level set to Rp0 is still never billed (code path kept for future rules).
        $this->levelKode('L1')->update(['iuran_bulanan' => 0]);
        $u = $this->buatUmkm([], 'L1');

        $this->sebagai($u)->get('/umkm/dashboard')->assertOk()->assertDontSee('Iuran Aplikasi Menunggu');
        $this->sebagai($u)->get('/umkm/iuran')->assertOk();

        $this->assertNull($this->nominal($u->umkm->id));
    }

    public function test_period_generation_uses_level_and_fallback_only_without_level(): void
    {
        $l1 = $this->buatUmkm([], 'L1');
        $l2 = $this->buatUmkm([], 'L2');
        $l3 = $this->buatUmkm([], 'L3');
        $tanpa = $this->buatUmkm(['level_id' => null]);

        $jumlah = app(IuranService::class)->generateFromPeriode($this->periode(45000));

        $this->assertSame(4, $jumlah);
        $this->assertSame(50000.0, $this->nominal($l1->umkm->id));
        $this->assertSame(50000.0, $this->nominal($l2->umkm->id));
        $this->assertSame(50000.0, $this->nominal($l3->umkm->id));
        $this->assertSame(45000.0, $this->nominal($tanpa->umkm->id));
    }

    public function test_existing_bill_is_not_changed(): void
    {
        $u = $this->buatUmkm([], 'L1');
        IuranBulanan::create([
            'umkm_id' => $u->umkm->id, 'periode' => '2026-11', 'nominal' => 20000,
            'status' => 'belum_bayar', 'jatuh_tempo' => '2026-11-30',
        ]);

        app(IuranService::class)->getOrCreate($u->umkm->id);
        app(IuranService::class)->generateMonthly('2026-11');

        $this->assertSame(20000.0, $this->nominal($u->umkm->id)); // old bill keeps its amount
        $this->assertSame(1, IuranBulanan::count());
    }

    public function test_production_pages_open_only_for_processing_umkm(): void
    {
        // 2026-11-29: production is switched on for every UMKM that processes materials.
        $u = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => true], 'L3');
        $this->assertTersedia($u, '/umkm/produksi');
        $this->assertTersedia($u, '/umkm/produksi/create');

        $dagang = $this->buatUmkm(['rumpun' => 'barang', 'memiliki_persediaan' => true, 'melakukan_produksi' => false], 'L3');
        $this->assertDiblokir($dagang, '/umkm/produksi');
    }
}

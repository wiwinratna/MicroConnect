<?php

namespace Tests\Feature;

use App\Models\JurnalUmum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/** The "Tidak seimbang" label follows the whole transaction, not one description or one page. */
class JurnalSeimbangTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    private User $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
        $this->u = $this->buatUmkm([], 'L3');
    }

    private function baris(string $keterangan, float $debit, float $kredit, ?string $tipe = null, ?int $ref = null): void
    {
        JurnalUmum::create([
            'umkm_id' => $this->u->umkm->id, 'tanggal' => '2026-12-01', 'kode_akun' => '115', 'nama_akun' => 'Akun uji',
            'keterangan' => $keterangan, 'debit' => $debit, 'kredit' => $kredit, 'ref_tipe' => $tipe, 'ref_id' => $ref,
        ]);
    }

    private function halaman(int $no = 1)
    {
        return $this->sebagai($this->u)->get(route('umkm.jurnal.index', ['page' => $no]))->assertOk();
    }

    public function test_production_with_two_descriptions_is_balanced(): void
    {
        $this->baris('Produksi PRD-1', 500, 0, 'produksi', 1);
        $this->baris('Produksi PRD-1 (bahan terpakai)', 0, 500, 'produksi', 1);

        $this->halaman()->assertSee('Produksi PRD-1 (bahan terpakai)')->assertDontSee('Tidak Seimbang');
    }

    public function test_transaction_split_over_two_pages_is_balanced(): void
    {
        foreach (range(1, 17) as $i) { // 3 rows each = 51 rows, one more than a page
            $this->baris("Jurnal Manual: {$i}", 100, 0, 'manual');
            $this->baris("Jurnal Manual: {$i}", 50, 0, 'manual');
            $this->baris("Jurnal Manual: {$i}", 0, 150, 'manual');
        }

        $this->halaman()->assertDontSee('Tidak Seimbang');
        $this->halaman(2)->assertSee('Jurnal Manual: 1')->assertDontSee('Tidak Seimbang');
    }

    public function test_unbalanced_transactions_are_still_marked(): void
    {
        $this->baris('Produksi PRD-2', 500, 0, 'produksi', 2);
        $this->baris('Produksi PRD-2 (bahan terpakai)', 0, 400, 'produksi', 2);
        $this->halaman()->assertSee('Tidak Seimbang');

        JurnalUmum::query()->delete();
        $this->baris('Jurnal Manual: timpang', 100, 0, 'manual');
        $this->halaman()->assertSee('Tidak Seimbang');
    }
}

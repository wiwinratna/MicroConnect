<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Every filter row looks and works the same (owner decision 2026-12-30): fields, one
 * "Terapkan" written as plain text and a bare reset icon back to the unfiltered page.
 */
class FilterSeragamTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanK3();
    }

    private function periksa($user, string $halaman, string $reset): void
    {
        $html = $this->sebagai($user)->get($halaman)->assertOk()->getContent();
        $jumlah = preg_match_all('/<form\b[^>]*class="saring"[^>]*>.*?<\/form>/s', $html, $form);

        $this->assertSame(1, $jumlah, $halaman);
        $this->assertStringContainsString('>Terapkan</button>', $form[0][0], $halaman);
        $this->assertStringContainsString('href="' . e($reset) . '" class="aksi-teks aksi-ikon"', $form[0][0], $halaman);
        $this->assertStringNotContainsString('class="btn', $form[0][0], $halaman);
        $this->assertDoesNotMatchRegularExpression('/>\s*(Reset|Atur ulang|Tampilkan)\s*</', $form[0][0], $halaman);
    }

    public function test_kadin_filters_share_one_look(): void
    {
        $admin = $this->buatAdminK3();
        foreach (['admin.dashboard', 'admin.umkm.index', 'admin.tickets.index', 'admin.pengajuan.riwayat'] as $rute) {
            $this->periksa($admin, route($rute), route($rute));
        }
        $terkirim = route('admin.notifikasi.index', ['kotak' => 'terkirim']);
        $this->periksa($admin, $terkirim, $terkirim);
    }

    public function test_umkm_filters_share_one_look(): void
    {
        $umkm = $this->buatUmkm();
        foreach (['umkm.dashboard', 'umkm.laporan.index', 'umkm.penjualan.index', 'umkm.pembelian.index', 'umkm.beban.index'] as $rute) {
            $this->periksa($umkm, route($rute), route($rute));
        }
    }
}

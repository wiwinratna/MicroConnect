<?php

namespace Tests\Feature;

use App\Helpers\JurnalTampilan;
use App\Models\BahanBaku;
use App\Models\Pelanggan;
use App\Models\Piutang;
use App\Models\Produk;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SiapkanModul;
use Tests\TestCase;

/**
 * Report display (owner decision 2026-12-08): item quantities carry the master-data
 * unit, and the general journal lists debit lines first with credit account names
 * indented and the date once per entry. Display only; amounts are untouched.
 */
class TampilanLaporanTest extends TestCase
{
    use RefreshDatabase, SiapkanModul;

    public function test_quantity_shows_unit_without_trailing_zeros(): void
    {
        $this->assertSame('1 kg', jumlah_satuan('1.000', 'kg'));
        $this->assertSame('1,5 kg', jumlah_satuan(1.5, 'kg'));
        $this->assertSame('15 bungkus', jumlah_satuan(15, 'bungkus'));
        $this->assertSame('2', jumlah_satuan(2, null));
    }

    public function test_item_list_joins_items_without_trailing_comma(): void
    {
        $details = [
            (object) ['qty' => '1.000', 'produk' => (object) ['nama_produk' => 'Timun', 'satuan' => 'kg']],
            (object) ['qty' => '2.000', 'produk' => (object) ['nama_produk' => 'Tomat', 'satuan' => 'kg']],
        ];

        $this->assertSame('Timun (1 kg), Tomat (2 kg)', daftar_item($details, 'produk', 'nama_produk'));
    }

    public function test_journal_lists_debits_first_and_marks_credits(): void
    {
        $baris = fn ($akun, $d, $k, $ket) => (object) ['tanggal' => '2026-12-08', 'ref_tipe' => 'penjualan', 'ref_id' => 1,
            'keterangan' => $ket, 'nama_akun' => $akun, 'debit' => $d, 'kredit' => $k];

        // Posted credit-first on purpose: the display must still put the debit on top.
        $hasil = JurnalTampilan::baris([
            $baris('Pendapatan Penjualan', 0, 10000, 'Penjualan PJ-1'),
            $baris('Kas', 10000, 0, 'Penjualan PJ-1'),
            $baris('Harga Pokok Penjualan', 6000, 0, 'HPP PJ-1'),
            $baris('Persediaan', 0, 6000, 'HPP PJ-1'),
        ]);

        $this->assertSame(['Kas', 'Pendapatan Penjualan', 'Harga Pokok Penjualan', 'Persediaan'],
            $hasil->map(fn ($b) => $b['j']->nama_akun)->all());
        $this->assertSame([true, false, true, false], $hasil->pluck('awal')->all());
        $this->assertSame([false, true, false, true], $hasil->pluck('kredit')->all());
        $this->assertSame('      Pendapatan Penjualan', JurnalTampilan::namaAkun($hasil[1]['j']));
    }

    public function test_report_page_shows_unit_and_indented_credit_account(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => false], 'L1');
        $p = Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P1', 'nama_produk' => 'Timun',
            'satuan' => 'kg', 'asal' => 'layanan', 'harga_jual' => 10000]);

        $this->sebagai($u)->post(route('umkm.etalase.checkout'), [
            'items' => json_encode([['id' => $p->id, 'qty' => 1]]), 'uang_dibayar' => 20000,
        ])->assertRedirect();

        $this->get('/umkm/laporan?bulan=' . now()->format('Y-m'))->assertOk()
            ->assertSee('Timun (1 kg)')
            ->assertDontSee('Timun (1.000)')
            ->assertSee('style="margin-left: 2rem;" >Pendapatan Penjualan</span>', false);
    }

    public function test_report_tables_end_with_total_row_and_tabs_look_clickable(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm(['rumpun' => 'jasa', 'memiliki_persediaan' => false], 'L1');
        $p = Produk::create(['umkm_id' => $u->umkm->id, 'kode_produk' => 'P1', 'nama_produk' => 'Timun',
            'satuan' => 'kg', 'asal' => 'layanan', 'harga_jual' => 10000]);

        $this->sebagai($u)->post(route('umkm.etalase.checkout'), [
            'items' => json_encode([['id' => $p->id, 'qty' => 1]]), 'uang_dibayar' => 20000,
        ])->assertRedirect();

        $this->get('/umkm/laporan?bulan=' . now()->format('Y-m'))->assertOk()
            ->assertSee('laporan-tab', false)
            ->assertSeeInOrder(['<tfoot>', 'Total Penjualan', 'Rp 10.000', '</tfoot>'], false)
            // Journal footer: total debit equals total credit (cash sale, revenue at item price).
            ->assertSeeInOrder(['<tfoot>', '>Total</td>', '10.000', '10.000', '</tfoot>'], false);
    }

    public function test_receivable_and_stock_tables_end_with_total_row(): void
    {
        $this->siapkanK3();
        $u = $this->buatUmkm([], 'L2');
        $umkmId = $u->umkm->id;
        $hari = now()->toDateString();

        $pel = Pelanggan::create(['umkm_id' => $umkmId, 'nama_pelanggan' => 'Bu Sari']);
        foreach ([[100000, 40000], [50000, 0]] as $n => [$awal, $bayar]) {
            Piutang::create(['umkm_id' => $umkmId, 'pelanggan_id' => $pel->id, 'kode_piutang' => "PT-{$n}",
                'tanggal' => $hari, 'jatuh_tempo' => $hari, 'nominal_awal' => $awal, 'sudah_dibayar' => $bayar,
                'sisa' => $awal - $bayar, 'status' => 'belum_lunas']);
        }

        // Two materials in different units: only the rupiah value may be added up.
        foreach ([['B1', 'kg', 2, 5000], ['B2', 'liter', 3, 4000]] as [$kode, $satuan, $qty, $harga]) {
            $b = BahanBaku::create(['kode_bahan' => $kode, 'umkm_id' => $umkmId, 'nama_bahan' => "Bahan {$kode}",
                'satuan' => $satuan, 'stok_awal' => 0]);
            StokMutasi::create(['umkm_id' => $umkmId, 'bahan_id' => $b->id, 'tanggal' => $hari,
                'jenis' => 'MASUK', 'qty' => $qty, 'harga_unit' => $harga, 'ref_tipe' => 'pembelian', 'ref_id' => 1]);
        }

        $this->sebagai($u)->get('/umkm/laporan?bulan=' . now()->format('Y-m'))->assertOk()
            ->assertSeeInOrder(['<tfoot>', '>Total</td>', 'Rp 150.000', 'Rp 40.000', 'Rp 110.000', '</tfoot>'], false)
            ->assertSeeInOrder(['<tfoot>', 'Total Nilai Persediaan Masuk', 'Rp 22.000', '</tfoot>'], false)
            // Stock columns hold quantities, so they must not be labelled as cash.
            ->assertSeeInOrder(['Mutasi Stok Persediaan', '>Masuk</th>', 'Keluar (Pakai/Jual)'], false)
            ->assertDontSee('Kas Masuk (Beli)');
    }
}

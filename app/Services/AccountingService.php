<?php

namespace App\Services;

use App\Models\Umkm;
use App\Models\Penjualan;
use App\Models\Piutang;
use App\Models\PiutangPembayaran;
use App\Models\JurnalUmum;
use Illuminate\Support\Facades\DB;

/**
 * AccountingService
 * 
 * Mengatur logic penjurnalan transaksi berdasarkan metode pencatatan
 * (Periodik / Perpetual).
 */
class AccountingService
{
    /**
     * Penjurnalan transaksi Penjualan.
     * 
     * @param Umkm $umkm UMKM profile untuk cek metode
     * @param Penjualan $penjualan Header penjualan
     * @param float $total nominal total penjualan
     * @param float $totalHpp total HPP produk yang terjual
     * @param bool $isKredit tunai atau piutang
     * @param Piutang|null $piutang record piutang (jika kredit)
     */
    public function jurnalPenjualan(Umkm $umkm, Penjualan $penjualan, float $total, float $totalHpp, bool $isKredit, ?Piutang $piutang = null, float $hppProdukJadi = 0)
    {
        // 1. Dapatkan COA
        $akunKas = $this->getAkun($umkm->id, '111', 'Kas');
        $akunPiutang = $this->getAkun($umkm->id, '113', 'Piutang Usaha');
        $akunPendapatan = $this->getAkun($umkm->id, '400', 'Pendapatan Penjualan');
        $akunHpp = $this->getAkun($umkm->id, '501', 'Harga Pokok Penjualan');
        $akunPersediaan = $this->getAkun($umkm->id, '114', 'Persediaan Bahan Baku');

        $ketPenjualan = 'Penjualan ' . $penjualan->kode_penjualan . ($penjualan->pembeli ? ' - ' . $penjualan->pembeli : '');

        $base = [
            'umkm_id'    => $umkm->id,
            'tanggal'    => $penjualan->tanggal,
            'ref_tipe'   => 'penjualan',
            'ref_id'   => $penjualan->id
        ];

        // Bersihkan jurnal penjualan sebelumnya jika edit/update
        JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', 'penjualan')->where('ref_id', $penjualan->id)->delete();

        // JURNAL PENDAPATAN
        if ($isKredit) {
            // Dr. Piutang Usaha
            $this->catat($base, $akunPiutang, $total, 0, $ketPenjualan . ' (Kredit)');
            // Cr. Pendapatan Penjualan
            $this->catat($base, $akunPendapatan, 0, $total, $ketPenjualan . ' (Kredit)');
        } else {
            // Dr. Kas
            $this->catat($base, $akunKas, $total, 0, $ketPenjualan . ' (Tunai)');
            // Cr. Pendapatan Penjualan
            $this->catat($base, $akunPendapatan, 0, $total, $ketPenjualan . ' (Tunai)');
        }

        // JURNAL HPP (Jika Perpetual)
        if (strtoupper($umkm->recording_method ?? 'PERIODIK') === 'PERPETUAL' && $totalHpp > 0) {
            $ketHpp = 'HPP atas ' . $penjualan->kode_penjualan;
            // Dr. HPP
            $this->catat($base, $akunHpp, $totalHpp, 0, $ketHpp);
            // Cr. Persediaan Bahan Baku for materials used directly by the sale (recipe)
            if ($totalHpp - $hppProdukJadi > 0) {
                $this->catat($base, $akunPersediaan, 0, $totalHpp - $hppProdukJadi, $ketHpp);
            }
            // Cr. Persediaan Produk Jadi for finished goods made through production
            if ($hppProdukJadi > 0) {
                $akunProdukJadi = $this->getAkun($umkm->id, '115', 'Persediaan Produk Jadi');
                $this->catat($base, $akunProdukJadi, 0, $hppProdukJadi, $ketHpp);
            }
        }
    }

    /**
     * Production journal (owner decision 2026-11-29, same for periodic and perpetual):
     * Dr Persediaan Produk Jadi (115) = material value + other costs;
     * Cr Persediaan Bahan (114) = material value; Cr Kas (111) = other costs paid.
     */
    public function jurnalProduksi(Umkm $umkm, \App\Models\Produksi $produksi, float $nilaiBahan, float $biayaLain): void
    {
        JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', 'produksi')->where('ref_id', $produksi->id)->delete();

        $base = ['umkm_id' => $umkm->id, 'tanggal' => $produksi->tanggal, 'ref_tipe' => 'produksi', 'ref_id' => $produksi->id];
        $ket = 'Produksi ' . $produksi->kode_produksi;

        $this->catat($base, $this->getAkun($umkm->id, '115', 'Persediaan Produk Jadi'), $nilaiBahan + $biayaLain, 0, $ket);
        if ($nilaiBahan > 0) {
            $this->catat($base, $this->getAkun($umkm->id, '114', 'Persediaan Bahan'), 0, $nilaiBahan, $ket . ' (bahan terpakai)');
        }
        if ($biayaLain > 0) {
            $this->catat($base, $this->getAkun($umkm->id, '111', 'Kas'), 0, $biayaLain, $ket . ' (biaya lain)');
        }
    }

    /**
     * Helper untuk mengambil data COA
     */
    private function getAkun(int $umkmId, string $kode, string $defaultNama)
    {
        $akun = DB::table('coa')
            ->where('umkm_id', $umkmId)
            ->where('kode_akun', $kode)
            ->first();

        if (!$akun) {
            // Auto create jika belum ada (opsional, tapi disarankan agar jurnal tidak error)
            $id = DB::table('coa')->insertGetId([
                'umkm_id' => $umkmId,
                'kode_akun' => $kode,
                'nama_akun' => $defaultNama,
                'header_akun' => substr($kode, 0, 1),
                'posisi_dr_cr' => in_array(substr($kode, 0, 1), ['1','5','6']) ? 'debit' : 'kredit',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return DB::table('coa')->where('id', $id)->first();
        }

        return $akun;
    }

    /**
     * Penjurnalan transaksi Pembelian (bahan baku dan/atau produk jadi dalam satu nota).
     * Bahan: Dr Persediaan Bahan 114 (perpetual) atau Pembelian 510 (periodik).
     * Produk jadi (keputusan pemilik 2026-12-09): Dr Persediaan Produk Jadi 115 pada kedua
     * metode, sama seperti pembelian lewat Produk > Stok. Kredit Kas 111 sebesar total nota.
     */
    public function jurnalPembelian(Umkm $umkm, \App\Models\Pembelian $pembelian, float $total, float $totalProduk = 0.0)
    {
        $totalBahan = round($total - $totalProduk, 2);
        $akunKas = $this->getAkun($umkm->id, '111', 'Kas');
        
        $base = [
            'umkm_id'    => $umkm->id,
            'tanggal'    => $pembelian->tanggal,
            'ref_tipe'   => 'pembelian',
            'ref_id'     => $pembelian->id
        ];

        JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', 'pembelian')->where('ref_id', $pembelian->id)->delete();

        $ketBeli = 'Pembelian ' . $pembelian->kode_pembelian . ($pembelian->supplier ? ' dari ' . $pembelian->supplier : '');

        if ($totalBahan > 0) {
            $akunBahan = strtoupper($umkm->recording_method ?? 'PERIODIK') === 'PERPETUAL'
                ? $this->getAkun($umkm->id, '114', 'Persediaan Bahan')
                : $this->getAkun($umkm->id, '510', 'Pembelian Bahan/Barang');
            // Dr. Persediaan Bahan (perpetual) / Pembelian (periodik)
            $this->catat($base, $akunBahan, $totalBahan, 0, $ketBeli);
        }
        if ($totalProduk > 0) {
            // Dr. Persediaan Produk Jadi
            $this->catat($base, $this->getAkun($umkm->id, '115', 'Persediaan Produk Jadi'), $totalProduk, 0, $ketBeli);
        }
        // Cr. Kas
        $this->catat($base, $akunKas, 0, $total, $ketBeli);
    }

    /**
     * Penjurnalan saat pelanggan membayar piutang.
     */
    public function jurnalPembayaranPiutang(Umkm $umkm, \App\Models\PiutangPembayaran $pembayaran)
    {
        $akunKas = $this->getAkun($umkm->id, '111', 'Kas');
        $akunPiutang = $this->getAkun($umkm->id, '113', 'Piutang Usaha');

        $base = [
            'umkm_id'    => $umkm->id,
            'tanggal'    => $pembayaran->tanggal_bayar,
            'ref_tipe'   => 'pembayaran_piutang',
            'ref_id'     => $pembayaran->id
        ];

        JurnalUmum::where('umkm_id', $umkm->id)->where('ref_tipe', 'pembayaran_piutang')->where('ref_id', $pembayaran->id)->delete();

        // Ambil nominal yang benar-benar dibayar (field = jumlah_bayar)
        $nominal = (float) ($pembayaran->jumlah_bayar ?? 0);

        // Guard: jangan buat jurnal jika nominal 0
        if ($nominal <= 0) {
            return;
        }

        // Buat keterangan yang informatif
        $piutang = $pembayaran->piutang;
        $namaPelanggan = $piutang && $piutang->pelanggan ? $piutang->pelanggan->nama_pelanggan : '';
        $kodePiutang = $piutang ? $piutang->kode_piutang : '';
        
        // Cek apakah ini pelunasan atau parsial
        $sisaSetelahBayar = $piutang ? (float) $piutang->sisa : 0;
        $isPelunasan = $sisaSetelahBayar <= 0;

        if ($isPelunasan) {
            $ket = "Pelunasan piutang pelanggan {$namaPelanggan} - Invoice {$kodePiutang}";
        } else {
            $ket = "Pembayaran parsial piutang pelanggan {$namaPelanggan} - Invoice {$kodePiutang}";
        }

        // Dr. Kas (uang masuk)
        $this->catat($base, $akunKas, $nominal, 0, $ket);
        
        // Cr. Piutang Usaha (piutang berkurang)
        $this->catat($base, $akunPiutang, 0, $nominal, $ket);
    }

    /**
     * Helper untuk insert ke tabel Jurnal Umum
     */
    private function catat(array $base, $akun, float $debit = 0, float $kredit = 0, string $keterangan = '')
    {
        JurnalUmum::create(array_merge($base, [
            'kode_akun' => $akun->kode_akun,
            'nama_akun' => $akun->nama_akun,
            'debit'     => $debit,
            'kredit'    => $kredit,
            'keterangan'=> $keterangan
        ]));
    }

    /**
     * Penjurnalan saldo awal bahan baku.
     *
     * Dr. Persediaan Bahan (114)
     * Cr. Modal Awal (300)
     *
     * @param Umkm $umkm
     * @param int $bahanId  ID bahan baku (dipakai sebagai ref_id)
     * @param string $tanggal  Tanggal pencatatan
     * @param float $nilaiTotal  stok_awal × harga_unit_awal
     */
    public function jurnalSaldoAwal(Umkm $umkm, int $bahanId, string $tanggal, float $nilaiTotal)
    {
        // Hapus jurnal saldo_awal_bahan lama untuk bahan ini (idempoten)
        JurnalUmum::where('umkm_id', $umkm->id)
            ->where('ref_tipe', 'saldo_awal_bahan')
            ->where('ref_id', $bahanId)
            ->delete();

        if ($nilaiTotal <= 0) {
            return; // Tidak perlu jurnal jika nilai = 0
        }

        $akunPersediaan = $this->getAkun($umkm->id, '114', 'Persediaan Bahan');
        $akunModalAwal  = $this->getAkun($umkm->id, '311', 'Modal Pemilik');

        $bahan = \App\Models\BahanBaku::find($bahanId);
        $ket = 'Saldo Awal Bahan: ' . ($bahan ? $bahan->nama_bahan : "ID#{$bahanId}");

        $base = [
            'umkm_id'  => $umkm->id,
            'tanggal'  => $tanggal,
            'ref_tipe' => 'saldo_awal_bahan',
            'ref_id'   => $bahanId,
        ];

        // Dr. Persediaan Bahan
        $this->catat($base, $akunPersediaan, $nilaiTotal, 0, $ket);
        // Cr. Modal Pemilik
        $this->catat($base, $akunModalAwal, 0, $nilaiTotal, $ket);
    }
}

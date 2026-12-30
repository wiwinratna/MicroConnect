<?php

namespace App\Helpers;

use App\Models\PenilaianLevel;
use App\Models\PilihanJawaban;
use App\Models\Umkm;
use App\Models\UmkmLevel;
use Illuminate\Support\Facades\DB;

/**
 * Says in plain words what a level is for, which reports it changes, and what the UMKM does next.
 * Shared by the UMKM result page and the Admin review page so both read the same.
 * Explanation only: scores and levels are never computed here.
 */
class PenjelasanLevel
{
    /** Report names as the UMKM reads them on the Laporan page. */
    private const NAMA = [
        'ringkasan_kas'     => 'Ringkasan Kas',
        'jurnal_umum'       => 'Jurnal Umum',
        'laporan_pembelian' => 'Laporan Pembelian',
        'laporan_penjualan' => 'Laporan Penjualan',
        'buku_besar'        => 'Buku Besar',
        'laba_rugi'         => 'Laba Rugi',
        'kartu_stok'        => 'Kartu Stok',
        'piutang'           => 'Laporan Piutang',
        'perubahan_modal'   => 'Perubahan Modal',
        'neraca'            => 'Neraca',
        'arus_kas'          => 'Arus Kas',
        'calk'              => 'CaLK',
    ];

    public static function gunanya(UmkmLevel $level, Umkm $umkm): string
    {
        return match ((int) $level->urutan) {
            1 => 'Tahu uang masuk, uang keluar, dan sisa kas',
            2 => isset(self::laporan($level, $umkm)['kartu_stok'])
                ? 'Tahu untung rugi, stok, dan piutang'
                : 'Tahu untung rugi dan piutang',
            3 => 'Tahu harta, utang, dan modal usaha',
            default => (string) $level->deskripsi,
        };
    }

    /**
     * What happens to the reports: [label => text]. Without an earlier level, the main reports of this one.
     *
     * @return array<string, string>
     */
    public static function perubahan(UmkmLevel $level, ?UmkmLevel $asal, Umkm $umkm): array
    {
        $kini = self::laporan($level, $umkm);

        if (!$asal) {
            $utama = array_filter($kini, fn ($kode) => !KatalogLaporan::diLainnya($kode, self::fitur($level)), ARRAY_FILTER_USE_KEY);

            return ['Laporan' => implode(', ', $utama ?: $kini)];
        }

        $lama = self::laporan($asal, $umkm);
        $baris = [];

        if ($baru = array_diff_key($kini, $lama)) {
            $baris['Laporan baru'] = implode(', ', $baru);
        }
        if ($hilang = array_diff_key($lama, $kini)) {
            $baris['Tidak tampil'] = implode(', ', $hilang) . ' (data tetap tersimpan)';
        }

        return $baris ?: ['Laporan' => 'Tidak berubah'];
    }

    /** "Naik dari Dasar", "Tetap", or "Turun dari Lanjut"; null without an earlier level. */
    public static function arah(UmkmLevel $level, ?UmkmLevel $asal): ?string
    {
        return match (true) {
            !$asal                          => null,
            $level->urutan > $asal->urutan  => 'Naik dari ' . $asal->nama_pendek,
            $level->urutan < $asal->urutan  => 'Turun dari ' . $asal->nama_pendek,
            default                         => 'Tetap',
        };
    }

    /** The level in force just before the Admin decided this reassessment. */
    public static function asal(PenilaianLevel $n): ?UmkmLevel
    {
        if ($n->jenis !== 'ulang' || !$n->level_akhir_id) {
            return null;
        }

        // The audit row knows about manual level changes made between two assessments.
        $audit = DB::table('log_audit')->where('aksi', 'penilaian_ulang.tetapkan')
            ->where('entitas_id', $n->id)->latest('id')->value('data_lama');
        $kode = json_decode((string) $audit, true)['level'] ?? null;

        return $kode
            ? UmkmLevel::where('kode', $kode)->first()
            : PenilaianLevel::with('levelAkhir')->where('umkm_id', $n->umkm_id)->where('id', '<', $n->id)
                ->whereNotNull('level_akhir_id')->latest('id')->first()?->levelAkhir;
    }

    /** @return array{0: string, 1: string} the next step and its kind: tunggu, tawaran, catat, or laporan */
    public static function langkah(PenilaianLevel $n, UmkmLevel $level): array
    {
        return match (true) {
            $n->status_peninjauan === 'menunggu' => ['Menunggu tinjauan Admin', 'tunggu'],
            $n->pendampingan->isNotEmpty() && $n->respon_pendampingan_pada === null
                => ['Pilih pendampingan dari KADIN', 'tawaran'],
            self::pencatatanBisaNaik($n) => ['Catat setiap transaksi', 'catat'],
            default => [match ((int) $level->urutan) {
                2 => 'Cek laba rugi setiap akhir bulan',
                3 => 'Cek neraca dan arus kas setiap akhir bulan',
                default => 'Cek ringkasan kas setiap akhir bulan',
            }, 'laporan'],
        };
    }

    /** The recording question is recognised by name, like omzet and modal in DataSistemService. */
    private static function pencatatanBisaNaik(PenilaianLevel $n): bool
    {
        $catat = $n->detail->first(fn ($d) => str_contains(strtolower((string) $d->indikator?->nama), 'pencatatan'));

        return $catat
            && $catat->skor < (int) PilihanJawaban::where('indikator_id', $catat->indikator_id)->max('skor');
    }

    /** Reports this UMKM really gets at a level: [code => name]. Stock reports also follow the business profile. */
    private static function laporan(UmkmLevel $level, Umkm $umkm): array
    {
        $fitur = self::fitur($level);

        return array_filter(self::NAMA, fn ($kode) => KatalogLaporan::aktifDi($kode, $fitur)
            && ($kode !== 'kartu_stok' || ModulAccess::lolosAturan('kartu_stok', $umkm)), ARRAY_FILTER_USE_KEY);
    }

    private static function fitur(UmkmLevel $level): array
    {
        return $level->fitur ?: FeatureAccess::forLevel((int) $level->urutan);
    }
}

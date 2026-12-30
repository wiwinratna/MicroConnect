<?php

namespace App\Helpers;

/**
 * Katalog laporan yang dapat diatur Admin per level (FR-18, Tabel 3.9).
 * Tiap laporan memuat kunci fitur halaman dan ekspornya di FeatureAccess.
 * Fitur lain (iuran, tiket, dan sebagainya) tidak diatur lewat katalog ini.
 */
class KatalogLaporan
{
    /** kode => [nama, [kunci fitur]] */
    public const DAFTAR = [
        'ringkasan_kas'     => ['Ringkasan Uang Masuk & Keluar', ['ringkasan_kas']],
        'jurnal_umum'       => ['Jurnal Umum', ['jurnal_umum', 'export_jurnal_umum']],
        'laporan_pembelian' => ['Laporan Pembelian', ['laporan_pembelian', 'export_laporan_pembelian']],
        'laporan_penjualan' => ['Laporan Penjualan', ['laporan_penjualan', 'export_laporan_penjualan']],
        'buku_besar'        => ['Buku Besar', ['buku_besar', 'export_buku_besar']],
        'laba_rugi'         => ['Laba Rugi', ['laba_rugi', 'export_laba_rugi']],
        'kartu_stok'        => ['Kartu Stok dan Rekap Stok', ['kartu_stok', 'export_kartu_stok', 'export_rekap_stok']],
        'piutang'           => ['Piutang dan Laporan Piutang', ['piutang', 'export_laporan_piutang']],
        'perubahan_modal'   => ['Perubahan Modal', ['perubahan_modal', 'export_perubahan_modal']],
        'neraca'            => ['Neraca (Laporan Posisi Keuangan)', ['neraca', 'export_neraca']],
        'arus_kas'          => ['Arus Kas', ['arus_kas', 'export_arus_kas']],
        'calk'              => ['Catatan atas Laporan Keuangan (CaLK)', ['calk', 'export_calk']],
    ];

    /** Semua kunci fitur yang dikelola katalog. */
    public static function semuaKunci(): array
    {
        return array_values(array_unique(array_merge(...array_column(self::DAFTAR, 1))));
    }

    /** Apakah laporan aktif pada daftar fitur (berdasarkan kunci halaman, elemen pertama). */
    public static function aktifDi(string $kode, array $fitur): bool
    {
        return in_array(self::DAFTAR[$kode][1][0], $fitur, true);
    }

    /** Is the report placed under "Laporan lainnya" in this feature list? */
    public static function diLainnya(string $kode, array $fitur): bool
    {
        return in_array(FeatureAccess::AWALAN_LAINNYA . $kode, $fitur, true);
    }

    /**
     * Apply the report choice to a feature list without touching non-report features.
     * $kodeLainnya: active reports to tuck under "Laporan lainnya".
     */
    public static function terapkan(array $fitur, array $kodeAktif, array $kodeLainnya = []): array
    {
        $fitur = array_values(array_filter(
            array_diff($fitur, self::semuaKunci()),
            fn ($k) => !str_starts_with($k, FeatureAccess::AWALAN_LAINNYA)
        ));

        foreach ($kodeAktif as $kode) {
            if (isset(self::DAFTAR[$kode])) {
                $fitur = array_merge($fitur, self::DAFTAR[$kode][1]);

                if (in_array($kode, $kodeLainnya, true)) {
                    $fitur[] = FeatureAccess::AWALAN_LAINNYA . $kode;
                }
            }
        }

        return array_values(array_unique($fitur));
    }
}

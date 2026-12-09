<?php

if (!function_exists('rupiah')) {
    /**
     * Format angka ke format rupiah: Rp 1.500.000
     *
     * @param float|int|null $amount
     * @param int $decimals  Jumlah desimal (default 0)
     * @return string
     */
    function rupiah($amount, int $decimals = 0): string
    {
        if ($amount === null || $amount === '') {
            return 'Rp 0';
        }
        return 'Rp ' . number_format((float) $amount, $decimals, ',', '.');
    }
}

if (!function_exists('rupiah_raw')) {
    /**
     * Konversi string rupiah terformat kembali ke angka mentah.
     * Contoh: "Rp 1.500.000" → 1500000
     *
     * @param string $formatted
     * @return float
     */
    function rupiah_raw(string $formatted): float
    {
        // Hapus "Rp", spasi, titik (pemisah ribuan)
        $clean = preg_replace('/[Rp\s\.]/', '', $formatted);
        // Ganti koma desimal ke titik
        $clean = str_replace(',', '.', $clean);
        return (float) $clean;
    }
}

if (!function_exists('format_angka')) {
    /**
     * Format angka umum (bukan uang).
     * Jika bulat, tampil tanpa desimal.
     * Jika pecahan, tampilkan desimal (maks 2 atau 3) tanpa trailing zero.
     *
     * @param float|int|string|null $amount
     * @return string
     */
    function format_angka($amount): string
    {
        if ($amount === null || $amount === '') {
            return '0';
        }
        $amount = (float) $amount;
        
        // Jika angka bulat sempurna
        if (floor($amount) == $amount) {
            return number_format($amount, 0, ',', '.');
        }

        // Jika pecahan, default 2 desimal maksimum
        $formatted = number_format($amount, 2, ',', '.');
        
        // Hapus nol berlebih di belakang koma (contoh: ,50 -> ,5)
        $formatted = rtrim($formatted, '0');
        // Hapus koma jika ternyata hanya koma yang tersisa (misal ,00 menjadi kosong)
        $formatted = rtrim($formatted, ',');
        
        return $formatted;
    }
}

if (!function_exists('feature_can')) {
    /**
     * Cek apakah user UMKM yang login boleh mengakses fitur tertentu.
     *
     * Shorthand untuk \App\Helpers\FeatureAccess::can($feature)
     *
     * @param string $feature  Kunci fitur (misal: 'buku_besar', 'kartu_stok')
     * @return bool
     *
     * Penggunaan di Blade:
     *   @if(feature_can('buku_besar')) ... @endif
     *
     * Penggunaan di PHP:
     *   if (!feature_can('buku_besar')) abort(403);
     */
    function feature_can(string $feature): bool
    {
        return \App\Helpers\FeatureAccess::can($feature);
    }
}

if (!function_exists('feature_level')) {
    /**
     * Kembalikan level UMKM user yang sedang login (integer 1–3).
     */
    function feature_level(): int
    {
        return \App\Helpers\FeatureAccess::getCurrentLevel();
    }
}

if (!function_exists('laporan_lainnya')) {
    /**
     * Is this report tucked under "Laporan lainnya" for the logged-in UMKM level?
     * Blade: @if(laporan_lainnya('jurnal_umum')) ... @endif
     */
    function laporan_lainnya(string $laporan): bool
    {
        return \App\Helpers\FeatureAccess::diLainnya($laporan);
    }
}

if (!function_exists('modul_boleh')) {
    /**
     * Apakah UMKM yang login boleh memakai modul operasional ini (rumpun + level).
     * Blade: @if(modul_boleh('bahan_baku')) ... @endif
     */
    function modul_boleh(string $modul): bool
    {
        return \App\Helpers\ModulAccess::boleh($modul);
    }
}

if (!function_exists('modul_label')) {
    /**
     * Label modul menurut rumpun UMKM (mis. "Produk" atau "Daftar Layanan Jasa").
     */
    function modul_label(string $modul, string $bawaan): string
    {
        return \App\Helpers\ModulAccess::label($modul, $bawaan);
    }
}

if (!function_exists('jumlah_satuan')) {
    /**
     * Quantity with its master-data unit for reports: "1 kg", "1,5 kg", "15 bungkus".
     */
    function jumlah_satuan($qty, ?string $satuan): string
    {
        return trim(format_angka($qty) . ' ' . (string) $satuan);
    }
}

if (!function_exists('daftar_item')) {
    /**
     * Item list for sales/purchase reports: "Timun (1 kg), Tomat (2 kg)".
     *
     * @param iterable $details  Detail rows (penjualan_detail or pembelian_detail)
     * @param string   $relasi   Item relation on the detail: 'produk' or 'bahan'
     * @param string   $field    Name field on the item: 'nama_produk' or 'nama_bahan'
     */
    function daftar_item(iterable $details, string $relasi, string $field): string
    {
        $baris = [];
        foreach ($details as $d) {
            $item = $d->{$relasi};
            $baris[] = ($item->{$field} ?? 'Item dihapus') . ' (' . jumlah_satuan($d->qty, $item->satuan ?? null) . ')';
        }

        return implode(', ', $baris);
    }
}

if (!function_exists('label_level')) {
    /**
     * Readable level for badges: "L3" becomes "Level 3"; no level gives "-".
     */
    function label_level(?string $kode): string
    {
        $angka = preg_replace('/\D/', '', (string) $kode);

        return $angka === '' ? '-' : 'Level ' . $angka;
    }
}

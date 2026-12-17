<?php

namespace App\Services\Notifikasi;

use InvalidArgumentException;

/**
 * Templat pesan notifikasi (master prompt Bagian 8), bahasa Indonesia.
 * Owner decision 2026-12-10: one item per line ("Email: ...", "Kata sandi awal: ...") so the
 * WhatsApp message is easy to read. Penampung {nama} diisi dari data; a line whose only
 * content is an empty placeholder disappears.
 */
class TemplatPesan
{
    public const TEMPLAT = [
        'registrasi_diterima' => "Halo {nama_pemilik},\n"
            . "terima kasih sudah mendaftar di MINNECT.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Status: menunggu verifikasi Admin KADIN\n\n"
            . "Kami akan mengabari lewat WhatsApp ini setelah akun Anda aktif.\n\n"
            . "Cek status pendaftaran:\n{alamat_status}",
        'akun_aktif' => "Selamat, akun MINNECT Anda sudah aktif.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Alamat masuk: {alamat_login}\n"
            . "Email: {username}\n"
            . "Kata sandi awal: {kata_sandi_awal}\n\n"
            . 'Setelah masuk, kata sandi bisa diganti di menu Profil UMKM, bagian Ubah password.',
        'pengajuan_ditolak' => "Halo {nama_pemilik},\n"
            . "mohon maaf, pendaftaran di MINNECT belum dapat disetujui.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Alasan: {alasan}\n\n"
            . "Silakan perbaiki data, lalu daftar ulang di:\n{alamat_daftar}",
        'periode_dibuka' => "Periode penilaian ulang MINNECT sudah dibuka.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Mulai: {tanggal_mulai}\n"
            . "Selesai: {tanggal_selesai}\n\n"
            . "Silakan masuk dan isi di menu Penilaian > Penilaian Ulang:\n{alamat_login}",
        // {periode} / {alasan_jika_berbeda} / {tindak_lanjut} / {pendampingan}: whole lines (the
        // mentoring block spans several), empty when not applicable (follow-up: owner decision
        // 2026-12-09; period and mentoring offer: 2026-12-10).
        'hasil_penilaian' => "Hasil penilaian level usaha Anda di MINNECT.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "{periode}\n"
            . "Level: {level_akhir}\n"
            . "{alasan_jika_berbeda}\n"
            . "{tindak_lanjut}\n\n"
            . "{pendampingan}\n\n"
            . 'Rinciannya ada di menu Penilaian > Hasil Penilaian.',
        // Dues notices (2026-12-10): sent when a bill is generated, and when Admin reminds.
        'iuran_terbit' => "Tagihan iuran MINNECT bulan {bulan} sudah terbit.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Nominal: {nominal}\n"
            . "Jatuh tempo: {jatuh_tempo}\n\n"
            . "Silakan bayar di menu Keuangan & Iuran > Iuran Bulanan:\n{alamat_login}",
        'iuran_pengingat' => "Pengingat iuran MINNECT bulan {bulan}.\n\n"
            . "Nama usaha: {nama_usaha}\n"
            . "Nominal: {nominal}\n"
            . "Jatuh tempo: {jatuh_tempo}\n"
            . "{keterangan_tempo}\n\n"
            . "Iuran ini belum kami terima. Silakan bayar di menu Keuangan & Iuran > Iuran Bulanan:\n{alamat_login}\n\n"
            . 'Abaikan pesan ini bila Anda sudah membayar.',
    ];

    /** Salinan aplikasi akun_aktif: tanpa kata sandi (sudah dikirim ke WhatsApp). */
    public const AKUN_AKTIF_APLIKASI = "Akun MINNECT Anda sudah aktif.\n\n"
        . "Nama usaha: {nama_usaha}\n"
        . "Email: {username}\n\n"
        . 'Kata sandi awal dikirim lewat WhatsApp dan bisa diganti kapan saja di menu Profil UMKM, bagian Ubah password.';

    public static function render(string $jenis, array $data, bool $untukAplikasi = false): string
    {
        $templat = ($untukAplikasi && $jenis === 'akun_aktif')
            ? self::AKUN_AKTIF_APLIKASI
            : (self::TEMPLAT[$jenis] ?? throw new InvalidArgumentException("Jenis notifikasi tidak dikenal: {$jenis}"));

        // Links filled automatically when not given.
        $data += [
            'alamat_login'  => route('login'),
            'alamat_status' => route('register.status'),
            'alamat_daftar' => route('register'),
        ];

        $hasil = [];
        foreach (explode("\n", $templat) as $baris) {
            // A line made of one placeholder only disappears when that placeholder is empty.
            if (preg_match('/^\{(\w+)\}$/', $baris, $m) && trim((string) ($data[$m[1]] ?? '')) === '') {
                continue;
            }

            // Jika penampung langsung diikuti titik di templat, titik penutup pada nilainya dibuang
            // supaya tidak jadi dua titik ("alasan.." -> "alasan.").
            $baris = preg_replace_callback('/\{(\w+)\}(\.)?/', function ($m) use ($data) {
                $nilai = (string) ($data[$m[1]] ?? '');

                return (isset($m[2]) && $m[2] === '.' ? rtrim($nilai, '.') : $nilai) . ($m[2] ?? '');
            }, $baris);

            // Keep line breaks; tidy spaces inside the line only.
            $hasil[] = trim(preg_replace('/[ \t]{2,}/', ' ', $baris));
        }

        // At most one blank line between paragraphs.
        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $hasil)));
    }
}

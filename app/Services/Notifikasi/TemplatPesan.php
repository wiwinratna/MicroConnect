<?php

namespace App\Services\Notifikasi;

use InvalidArgumentException;

/**
 * Templat pesan notifikasi (master prompt Bagian 8), bahasa Indonesia.
 * Penampung {nama} diisi dari data; penampung yang tidak ada dibiarkan kosong.
 */
class TemplatPesan
{
    public const TEMPLAT = [
        'registrasi_diterima' => 'Halo {nama_pemilik}, terima kasih sudah mendaftarkan {nama_usaha} di MINECT. Pendaftaran Anda sudah kami terima dan sedang diverifikasi oleh Admin KADIN. Kami akan mengabari lewat WhatsApp ini setelah akun Anda aktif.',
        'akun_aktif'          => 'Selamat, akun MINECT {nama_usaha} sudah aktif dan bisa digunakan. Masuk di {alamat_login} dengan Email: {username}. Kata sandi awal: {kata_sandi_awal}. Silakan ganti kata sandi lewat menu Profil UMKM setelah masuk.',
        'pengajuan_ditolak'   => 'Pengajuan {nama_usaha} belum dapat disetujui. Alasan: {alasan}. Anda dapat mendaftar ulang.',
        'periode_dibuka'      => 'Periode penilaian ulang MINECT dibuka {tanggal_mulai}–{tanggal_selesai}. Silakan isi penilaian melalui menu Penilaian.',
        // {tindak_lanjut}: coaching follow-up from the admin, only when filled (owner decision 2026-12-09).
        'hasil_penilaian'     => 'Hasil penilaian {nama_usaha}: level {level_akhir}. {alasan_jika_berbeda} {tindak_lanjut}',
    ];

    /** Salinan aplikasi akun_aktif: tanpa kata sandi (sudah dikirim ke WhatsApp). */
    public const AKUN_AKTIF_APLIKASI = 'Akun MINECT {nama_usaha} telah aktif. Email: {username}. Anda dapat mengganti kata sandi awal kapan saja lewat menu Profil UMKM.';

    public static function render(string $jenis, array $data, bool $untukAplikasi = false): string
    {
        $templat = ($untukAplikasi && $jenis === 'akun_aktif')
            ? self::AKUN_AKTIF_APLIKASI
            : (self::TEMPLAT[$jenis] ?? throw new InvalidArgumentException("Jenis notifikasi tidak dikenal: {$jenis}"));

        // Login address for the account message; filled automatically when not given.
        $data += ['alamat_login' => route('login')];

        // Jika penampung langsung diikuti titik di templat, titik penutup pada nilainya dibuang
        // supaya tidak jadi dua titik ("alasan.." -> "alasan.").
        $pesan = preg_replace_callback('/\{(\w+)\}(\.)?/', function ($m) use ($data) {
            $nilai = (string) ($data[$m[1]] ?? '');

            return (isset($m[2]) && $m[2] === '.' ? rtrim($nilai, '.') : $nilai) . ($m[2] ?? '');
        }, $templat);

        return trim(preg_replace('/\s{2,}/', ' ', $pesan));
    }
}

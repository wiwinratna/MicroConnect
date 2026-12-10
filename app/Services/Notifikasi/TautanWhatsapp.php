<?php

namespace App\Services\Notifikasi;

use App\Helpers\NomorWa;
use App\Models\IuranBulanan;
use App\Models\Notifikasi;
use App\Models\PengajuanPendaftaran;
use App\Models\PenilaianLevel;
use App\Services\NotificationService;

/**
 * Click-to-chat link (wa.me) so the Admin can send the submission message from
 * their own WhatsApp, without a paid gateway. The text is the WhatsApp message the
 * system already recorded for the submission's current status; when none exists
 * it is rendered again from the same template.
 */
class TautanWhatsapp
{
    private const JENIS = [
        'menunggu'  => ['registrasi_diterima', 'Kirim konfirmasi pendaftaran'],
        'disetujui' => ['akun_aktif', 'Kirim info akun aktif'],
        'ditolak'   => ['pengajuan_ditolak', 'Kirim alasan penolakan'],
    ];

    /** @return array{url: string, label: string, isi: string, pratinjau: string}|null */
    public static function untukPengajuan(PengajuanPendaftaran $pengajuan): ?array
    {
        $nomor = NomorWa::normalisasi($pengajuan->no_wa);

        if ($nomor === '' || !isset(self::JENIS[$pengajuan->status])) {
            return null;
        }

        [$jenis, $label] = self::JENIS[$pengajuan->status];

        $isi = Notifikasi::where('pengajuan_id', $pengajuan->id)
            ->where('saluran', 'whatsapp')->where('jenis', $jenis)
            ->latest('id')->value('isi') ?? self::render($jenis, $pengajuan);

        // Templates now carry their own link (2026-12-10); older stored messages get the status link.
        if ($pengajuan->status !== 'disetujui' && !str_contains($isi, route('register'))) {
            $isi .= "\n\nCek status pendaftaran:\n" . route('register.status');
        }

        return [
            'url'       => 'https://wa.me/' . $nomor . '?text=' . rawurlencode($isi),
            'label'     => $label,
            'isi'       => $isi,
            'pratinjau' => (new Notifikasi(['isi' => $isi]))->isiTersamar(),
        ];
    }

    /**
     * Dues reminder from the Admin's own WhatsApp (2026-12-10): only for an unpaid bill whose
     * UMKM has a WhatsApp number.
     *
     * @return array{url: string, isi: string}|null
     */
    public static function untukIuran(IuranBulanan $iuran): ?array
    {
        $umkm = $iuran->umkm;
        $nomor = NomorWa::normalisasi($umkm?->user?->no_wa ?: $umkm?->no_whatsapp);

        if ($nomor === '' || !$iuran->isBayarable()) {
            return null;
        }

        $isi = TemplatPesan::render('iuran_pengingat', NotificationService::dataIuran($iuran));

        return ['url' => 'https://wa.me/' . $nomor . '?text=' . rawurlencode($isi), 'isi' => $isi];
    }

    /**
     * Result of a reviewed re-assessment, with its period and mentoring offer, sent from the
     * Admin's own WhatsApp (2026-12-10). Null before the review or without a WhatsApp number.
     *
     * @return array{url: string, isi: string, nomor: string}|null
     */
    public static function untukHasilPenilaian(PenilaianLevel $penilaian): ?array
    {
        $umkm = $penilaian->umkm;
        $nomor = NomorWa::normalisasi($umkm?->user?->no_wa ?: $umkm?->no_whatsapp);

        if ($nomor === '' || $penilaian->status_peninjauan !== 'selesai' || !$penilaian->levelAkhir) {
            return null;
        }

        $isi = TemplatPesan::render('hasil_penilaian', NotificationService::dataHasilDari($penilaian));

        return ['url' => 'https://wa.me/' . $nomor . '?text=' . rawurlencode($isi), 'isi' => $isi, 'nomor' => $nomor];
    }

    private static function render(string $jenis, PengajuanPendaftaran $pengajuan): string
    {
        return TemplatPesan::render($jenis, [
            'nama_pemilik'    => $pengajuan->nama_pemilik,
            'nama_usaha'      => $pengajuan->nama_usaha,
            'alasan'          => $pengajuan->alasan_penolakan,
            'username'        => $pengajuan->email,
            'kata_sandi_awal' => (string) config('minect.initial_password'),
        ]);
    }
}

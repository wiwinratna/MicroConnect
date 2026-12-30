<?php

namespace App\Services;

use App\Models\IuranBulanan;
use App\Models\Notifikasi;
use App\Models\PengajuanPendaftaran;
use App\Models\PenilaianLevel;
use App\Models\Umkm;
use App\Services\Notifikasi\NotifikasiDriver;
use App\Services\Notifikasi\TemplatPesan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Notifikasi satu arah (FR-06, FR-12). Dua tahap agar tidak memblokir proses utama:
 *  1) catat()          : menulis baris notifikasi; dipanggil DI DALAM transaksi keputusan (BR-13).
 *  2) kirimTertunda()  : mengirim lewat driver SETELAH respons dikirim ke pengguna.
 *
 * Tiap kejadian menulis dua baris: whatsapp (lewat driver; gagal tidak menghentikan apa pun)
 * dan aplikasi (salinan untuk Kotak Notifikasi, selalu tersedia). Tanpa pengulangan kirim.
 */
class NotificationService
{
    public function __construct(private NotifikasiDriver $driver) {}

    /**
     * Tulis baris notifikasi. Baris whatsapp dilewati jika tidak ada nomor tujuan.
     *
     * @return Notifikasi[] baris whatsapp yang perlu dikirim
     */
    public function catat(string $jenis, array $data, ?string $noTujuan, ?int $umkmId, ?int $pengajuanId): array
    {
        $noTujuan = trim((string) $noTujuan);
        $perluKirim = [];

        // Salinan aplikasi: langsung dianggap terkirim, tidak bergantung pada WhatsApp.
        Notifikasi::create([
            'umkm_id'      => $umkmId,
            'pengajuan_id' => $pengajuanId,
            'no_tujuan'    => $noTujuan !== '' ? $noTujuan : '-',
            'jenis'        => $jenis,
            'saluran'      => 'aplikasi',
            'isi'          => TemplatPesan::render($jenis, $data, untukAplikasi: true),
            'status'       => 'terkirim',
            'dikirim_pada' => now(),
        ]);

        if ($noTujuan !== '') {
            $perluKirim[] = Notifikasi::create([
                'umkm_id'      => $umkmId,
                'pengajuan_id' => $pengajuanId,
                'no_tujuan'    => $noTujuan,
                'jenis'        => $jenis,
                'saluran'      => 'whatsapp',
                'isi'          => TemplatPesan::render($jenis, $data),
                'status'       => 'antri',
            ]);
        }

        return $perluKirim;
    }

    /** Tell KADIN about something a UMKM or applicant just did. In the app only, never over WhatsApp. */
    public function kabariKadin(string $jenis, string $isi, ?int $umkmId = null, ?int $pengajuanId = null, ?int $rujukanId = null): void
    {
        $this->kabari('kadin', $jenis, $isi, $umkmId, $pengajuanId, $rujukanId);
    }

    /** Short in-app notice for one UMKM (tickets, mentoring, dues received). */
    public function kabariUmkm(string $jenis, string $isi, int $umkmId, ?int $rujukanId = null): void
    {
        $this->kabari('umkm', $jenis, $isi, $umkmId, null, $rujukanId);
    }

    /** Called after the activity itself is saved; a failure here must never undo or block it. */
    private function kabari(string $untuk, string $jenis, string $isi, ?int $umkmId, ?int $pengajuanId, ?int $rujukanId): void
    {
        try {
            Notifikasi::create([
                'untuk' => $untuk, 'umkm_id' => $umkmId, 'pengajuan_id' => $pengajuanId, 'rujukan_id' => $rujukanId,
                'no_tujuan' => '-', 'jenis' => $jenis, 'saluran' => 'aplikasi', 'isi' => $isi,
                'status' => 'terkirim', 'dikirim_pada' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function catatRegistrasiDiterima(PengajuanPendaftaran $pengajuan): array
    {
        return $this->catat('registrasi_diterima', [
            'nama_pemilik' => $pengajuan->nama_pemilik,
            'nama_usaha'   => $pengajuan->nama_usaha,
        ], $pengajuan->no_wa, null, $pengajuan->id);
    }

    public function catatAkunAktif(PengajuanPendaftaran $pengajuan, Umkm $umkm, string $sandiAwal): array
    {
        return $this->catat('akun_aktif', [
            'nama_usaha'      => $pengajuan->nama_usaha,
            'username'        => $pengajuan->email,
            'kata_sandi_awal' => $sandiAwal,
        ], $pengajuan->no_wa, $umkm->id, $pengajuan->id);
    }

    public function catatPengajuanDitolak(PengajuanPendaftaran $pengajuan, string $alasan): array
    {
        return $this->catat('pengajuan_ditolak', [
            'nama_pemilik' => $pengajuan->nama_pemilik,
            'nama_usaha'   => $pengajuan->nama_usaha,
            'alasan'       => $alasan,
        ], $pengajuan->no_wa, null, $pengajuan->id);
    }

    /** FR-21: pemberitahuan periode penilaian ulang dibuka, untuk satu UMKM aktif. */
    public function catatPeriodeDibuka(Umkm $umkm, \App\Models\PeriodePenilaian $periode): array
    {
        return $this->catat('periode_dibuka', [
            'nama_usaha'      => $umkm->nama_usaha,
            'tanggal_mulai'   => $periode->tanggal_mulai->translatedFormat('j F Y'),
            'tanggal_selesai' => $periode->tanggal_selesai->translatedFormat('j F Y'),
        ], $this->nomorTujuan($umkm), $umkm->id, null);
    }

    /**
     * FR-25: hasil penilaian; alasan hanya disebut bila level akhir berbeda dari rekomendasi.
     * With a re-assessment the message also names its period and the offered mentoring (2026-12-10).
     */
    public function catatHasilPenilaian(
        Umkm $umkm, string $levelAkhir, ?string $alasanJikaBerbeda, ?string $tindakLanjut = null, ?PenilaianLevel $penilaian = null
    ): array {
        return $this->catat(
            'hasil_penilaian', self::dataHasil($umkm, $levelAkhir, $alasanJikaBerbeda, $tindakLanjut, $penilaian),
            $this->nomorTujuan($umkm), $umkm->id, null
        );
    }

    /** Placeholder values of a reviewed assessment, for the stored notice and the wa.me button. */
    public static function dataHasilDari(PenilaianLevel $penilaian): array
    {
        return self::dataHasil(
            $penilaian->umkm, (string) $penilaian->levelAkhir?->nama_level,
            $penilaian->alasan_penetapan, $penilaian->tindak_lanjut_pembinaan, $penilaian
        );
    }

    private static function dataHasil(
        Umkm $umkm, string $levelAkhir, ?string $alasanJikaBerbeda, ?string $tindakLanjut, ?PenilaianLevel $penilaian
    ): array {
        // Each on its own line of the message; empty (line dropped) when not applicable.
        $periode = $penilaian?->periode;
        $tawaran = $penilaian ? $penilaian->pendampingan()->with('opsi')->get() : collect();

        // Mentoring offer (FR-37): listed here, but the UMKM answers inside the app.
        $pendampingan = $tawaran->isEmpty() ? '' : "KADIN menawarkan pendampingan untuk usaha Anda:\n"
            . $tawaran->map(fn ($t) => '- ' . $t->opsi?->nama . ($t->opsi?->kelompok === 'opsional' ? ' (opsional)' : ''))->implode("\n")
            . "\nSilakan masuk untuk memilih ikut atau tidak:\n" . route('login');

        return [
            'nama_usaha'          => $umkm->nama_usaha,
            'periode'             => $periode ? 'Periode: ' . $periode->nama . ' ('
                . $periode->tanggal_mulai->translatedFormat('j F Y') . ' - ' . $periode->tanggal_selesai->translatedFormat('j F Y') . ')' : '',
            'level_akhir'         => $levelAkhir,
            'alasan_jika_berbeda' => filled($alasanJikaBerbeda) ? 'Alasan: ' . trim($alasanJikaBerbeda) : '',
            // Coaching follow-up set by the admin (owner decision 2026-12-09); empty when not filled.
            'tindak_lanjut'       => filled($tindakLanjut) ? 'Tindak lanjut pembinaan: ' . trim($tindakLanjut) : '',
            'pendampingan'        => $pendampingan,
        ];
    }

    /** Dues notice: a new monthly bill was generated (2026-12-10). */
    public function catatIuranTerbit(IuranBulanan $iuran): array
    {
        return $this->catatIuran('iuran_terbit', $iuran);
    }

    /** Dues reminder sent by Admin for an unpaid bill (2026-12-10). */
    public function catatPengingatIuran(IuranBulanan $iuran): array
    {
        return $this->catatIuran('iuran_pengingat', $iuran);
    }

    /** Placeholder values for the dues templates. */
    public static function dataIuran(IuranBulanan $iuran): array
    {
        return [
            'nama_usaha'       => $iuran->umkm?->nama_usaha,
            'bulan'            => Carbon::createFromFormat('Y-m', $iuran->periode)->startOfMonth()->translatedFormat('F Y'),
            'nominal'          => rupiah($iuran->nominal),
            'jatuh_tempo'      => $iuran->jatuh_tempo?->translatedFormat('j F Y') ?? '-',
            'keterangan_tempo' => $iuran->isTerlambat() ? 'Status: sudah lewat jatuh tempo' : '',
        ];
    }

    private function catatIuran(string $jenis, IuranBulanan $iuran): array
    {
        $umkm = $iuran->umkm()->with('user')->first();

        return $umkm ? $this->catat($jenis, self::dataIuran($iuran), $this->nomorTujuan($umkm), $umkm->id, null) : [];
    }

    /** Nomor WhatsApp akun (users.no_wa) atau, untuk UMKM lama, umkm.no_whatsapp; kosong bila tidak ada. */
    public function nomorTujuan(Umkm $umkm): string
    {
        $nomor = $umkm->user?->no_wa ?: $umkm->no_whatsapp;

        return \App\Helpers\NomorWa::normalisasi($nomor);
    }

    /**
     * Kirim baris yang sudah tercatat. Di HTTP dijalankan setelah respons terkirim;
     * di konsol (artisan, tes) langsung dijalankan.
     *
     * @param Notifikasi[] $baris
     */
    public function kirimTertunda(array $baris): void
    {
        $ids = array_map(fn (Notifikasi $n) => $n->id, $baris);

        if ($ids === []) {
            return;
        }

        $proses = function () use ($ids) {
            foreach ($ids as $id) {
                $this->proses($id);
            }
        };

        app()->runningInConsole() ? $proses() : app()->terminating($proses);
    }

    /** Kirim satu notifikasi lewat driver; kegagalan dicatat, tidak dilempar ke pemanggil. */
    public function proses(int $id): void
    {
        $notifikasi = Notifikasi::find($id);

        if (!$notifikasi || $notifikasi->status !== 'antri') {
            return; // sudah diproses (idempoten)
        }

        try {
            $this->driver->kirim($notifikasi);

            $notifikasi->update([
                'status'       => 'terkirim',
                'percobaan'    => $notifikasi->percobaan + 1,
                'dikirim_pada' => now(),
                'pesan_galat'  => null,
            ]);
        } catch (Throwable $e) {
            Log::warning('[notifikasi] pengiriman gagal', ['id' => $id, 'jenis' => $notifikasi->jenis, 'galat' => $e->getMessage()]);

            $notifikasi->update([
                'status'      => 'gagal',
                'percobaan'   => $notifikasi->percobaan + 1,
                'pesan_galat' => Str::limit($e->getMessage(), 500, ''),
            ]);
        }
    }
}

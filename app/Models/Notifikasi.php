<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu notifikasi. Tiap kejadian menulis dua baris: saluran whatsapp (dikirim lewat driver)
 * dan saluran aplikasi (salinan untuk Kotak Notifikasi). Tabel ini terpisah dari
 * notifikasi_log v1.0 karena calon UMKM belum punya baris umkm.
 */
class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $fillable = [
        'untuk', 'umkm_id', 'pengajuan_id', 'rujukan_id', 'no_tujuan', 'jenis', 'saluran',
        'isi', 'status', 'percobaan', 'dikirim_pada', 'dibaca_pada', 'pesan_galat',
    ];

    protected $casts = [
        'dikirim_pada' => 'datetime',
        'dibaca_pada'  => 'datetime',
    ];

    /** Name of each type as shown on screen. */
    public const LABEL = [
        'registrasi_diterima'  => 'Registrasi Diterima',
        'akun_aktif'           => 'Akun Aktif',
        'pengajuan_ditolak'    => 'Pengajuan Ditolak',
        'periode_dibuka'       => 'Periode Penilaian Dibuka',
        'hasil_penilaian'      => 'Hasil Penilaian',
        'iuran_terbit'         => 'Tagihan Iuran Terbit',
        'iuran_pengingat'      => 'Pengingat Iuran',
        'pengajuan_baru'       => 'Pengajuan Baru',
        'penilaian_dikirim'    => 'Penilaian Ulang Masuk',
        'pendampingan_dijawab' => 'Jawaban Pendampingan',
        'tiket_masuk'          => 'Pesan Tiket Masuk',
        'tiket_dibalas'        => 'Tiket Dibalas',
        'pendampingan_selesai' => 'Pendampingan Selesai',
        'iuran_dibayar'        => 'Iuran Dibayar',
    ];

    /** Activity coming in to KADIN; shared by all Admin accounts. */
    public function scopeUntukKadin(Builder $query): Builder
    {
        return $query->where('untuk', 'kadin')->where('saluran', 'aplikasi');
    }

    /** The in-app copies of one UMKM. */
    public function scopeUntukUmkm(Builder $query, int $umkmId): Builder
    {
        return $query->where('untuk', 'umkm')->where('saluran', 'aplikasi')->where('umkm_id', $umkmId);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->whereNull('dibaca_pada');
    }

    public function label(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }

    /** Page where the reader continues; null when there is none. */
    public function tautan(): ?string
    {
        if ($this->untuk === 'kadin') {
            return match (true) {
                $this->jenis === 'pengajuan_baru' && (bool) $this->pengajuan_id => route('admin.pengajuan.show', $this->pengajuan_id),
                $this->jenis === 'penilaian_dikirim' && (bool) $this->rujukan_id => route('admin.penilaian-ulang.show', $this->rujukan_id),
                $this->jenis === 'pendampingan_dijawab' && (bool) $this->rujukan_id => route('admin.pendampingan.show', $this->rujukan_id),
                $this->jenis === 'tiket_masuk' && (bool) $this->rujukan_id => route('admin.tickets.show', $this->rujukan_id),
                $this->jenis === 'iuran_dibayar' && (bool) $this->umkm_id => route('admin.umkm.show', $this->umkm_id),
                default => null,
            };
        }

        return match ($this->jenis) {
            'akun_aktif' => route('umkm.profile'),
            'periode_dibuka' => route('umkm.penilaian-ulang.index'),
            'hasil_penilaian', 'pendampingan_selesai' => route('umkm.penilaian.index'),
            'iuran_terbit', 'iuran_pengingat', 'iuran_dibayar' => route('umkm.iuran.index'),
            'tiket_dibalas' => $this->rujukan_id ? route('umkm.tickets.show', $this->rujukan_id) : route('umkm.tickets.index'),
            default => null,
        };
    }

    /**
     * Mark the rows shown on this page as read and return the ids that were still new.
     *
     * @return int[]
     */
    public static function tandaiDibaca(iterable $baris): array
    {
        $baru = collect($baris)->filter(fn (self $n) => $n->dibaca_pada === null)->pluck('id')->all();

        if ($baru !== []) {
            self::whereIn('id', $baru)->update(['dibaca_pada' => now()]);
        }

        return $baru;
    }

    /** Isi untuk layar Admin: kata sandi awal disamarkan. Pesan tersimpan tidak diubah. */
    public function isiTersamar(): string
    {
        // New messages (2026-12-10) put the password on its own line; older ones end it with ". Silakan".
        return preg_replace('/(Kata sandi awal: )[^\n]*?(\. Silakan|$)/mu', '$1••••••••$2', (string) $this->isi);
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class, 'umkm_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Data calon UMKM sebelum akun ada (BR-06, BR-13). Tanpa kata sandi. */
class PengajuanPendaftaran extends Model
{
    protected $table = 'pengajuan_pendaftaran';

    protected $fillable = [
        'umkm_id', 'nama_pemilik', 'email', 'username', 'no_wa',
        'nama_usaha', 'nib', 'alamat', 'no_telepon',
        'jenis_usaha_id', 'rumpun', 'memiliki_persediaan', 'melakukan_produksi',
        'persetujuan_data_pribadi', 'tanggal_persetujuan',
        'perlu_keputusan_admin', 'tanggal_pengajuan', 'status',
        'alasan_penolakan', 'diverifikasi_oleh', 'tanggal_verifikasi',
    ];

    protected $casts = [
        'memiliki_persediaan'      => 'boolean',
        'melakukan_produksi'       => 'boolean',
        'persetujuan_data_pribadi' => 'boolean',
        'perlu_keputusan_admin'    => 'boolean',
        'tanggal_persetujuan'      => 'datetime',
        'tanggal_pengajuan'        => 'datetime',
        'tanggal_verifikasi'       => 'datetime',
    ];

    public function penilaian(): HasOne
    {
        return $this->hasOne(PenilaianLevel::class, 'pengajuan_id');
    }

    public function jenisUsaha(): BelongsTo
    {
        return $this->belongsTo(JenisUsaha::class, 'jenis_usaha_id');
    }

    /** Admin who approved or rejected the submission. */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Submissions that share the email, WhatsApp number, or NIB with this one,
     * this one included: the applicant's submission history.
     */
    public function scopeDataSama(Builder $query, self $pengajuan): Builder
    {
        return $query->where(function (Builder $w) use ($pengajuan) {
            $w->where('email', $pengajuan->email)->orWhere('no_wa', $pengajuan->no_wa);

            if (filled($pengajuan->nib)) {
                $w->orWhere('nib', $pengajuan->nib);
            }
        });
    }

    /** History with the same data, oldest first. */
    public function riwayatDataSama(): Collection
    {
        return static::query()->dataSama($this)->with('verifikator:id,name')
            ->orderBy('tanggal_pengajuan')->orderBy('id')->get();
    }

    /**
     * Earlier rejections per submission, for a list of submissions, in two queries.
     *
     * @return array<int, int> submission id => number of earlier rejections
     */
    public static function jumlahDitolakSebelumnya(iterable $daftar): array
    {
        $daftar = collect($daftar);

        if ($daftar->isEmpty()) {
            return [];
        }

        $ditolak = static::query()->where('status', 'ditolak')
            ->where(function (Builder $w) use ($daftar) {
                $w->whereIn('email', $daftar->pluck('email'))
                  ->orWhereIn('no_wa', $daftar->pluck('no_wa'))
                  ->orWhereIn('nib', $daftar->pluck('nib')->filter()->values());
            })
            ->get(['id', 'email', 'no_wa', 'nib', 'tanggal_pengajuan']);

        return $daftar->mapWithKeys(fn (self $p) => [$p->id => $ditolak->filter(fn (self $d) =>
            $d->id < $p->id
            && ($d->email === $p->email || $d->no_wa === $p->no_wa || (filled($p->nib) && $d->nib === $p->nib))
        )->count()])->all();
    }
}

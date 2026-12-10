<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Mentoring option offered after a re-assessment; Admin can add, edit and deactivate (no delete). */
class OpsiPendampingan extends Model
{
    protected $table = 'opsi_pendampingan';

    protected $fillable = ['kode', 'nama', 'deskripsi', 'kelompok', 'tingkat_minimal', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public const TINGKAT = ['ringan' => 'Ringan', 'sedang' => 'Sedang', 'berat' => 'Berat'];

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true)->orderBy('urutan')->orderBy('id');
    }

    public function opsional(): bool
    {
        return $this->kelompok === 'opsional';
    }
}

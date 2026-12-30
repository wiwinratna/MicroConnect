<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One mentoring option offered on a re-assessment, and what the UMKM did with it. */
class PenilaianPendampingan extends Model
{
    protected $table = 'penilaian_pendampingan';

    protected $fillable = ['penilaian_id', 'opsi_id', 'sumber', 'status', 'dipilih_pada', 'selesai_pada', 'diselesaikan_oleh'];

    protected $casts = [
        'dipilih_pada' => 'datetime',
        'selesai_pada' => 'datetime',
    ];

    public const STATUS = [
        'ditawarkan'    => 'Ditawarkan',
        'dipilih'       => 'Diminta',
        'tidak_dipilih' => 'Tidak dipilih',
        'selesai'       => 'Selesai',
    ];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(PenilaianLevel::class, 'penilaian_id');
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(OpsiPendampingan::class, 'opsi_id');
    }
}

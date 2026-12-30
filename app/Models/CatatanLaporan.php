<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Free text the UMKM adds to the CaLK of one month (`bulan` = Y-m). */
class CatatanLaporan extends Model
{
    protected $table = 'catatan_laporan';

    protected $fillable = ['umkm_id', 'bulan', 'isi'];
}

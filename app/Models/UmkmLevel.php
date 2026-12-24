<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UmkmLevel extends Model
{
    use HasFactory;
    protected $table = 'umkm_level';

    protected $fillable = [
        'kode',
        'nama_level',
        'urutan',
        'skor_min',
        'skor_max',
        'deskripsi',
        'fitur',
        'iuran_bulanan',
    ];

    protected $casts = [
        'fitur' => 'array',   // biar fitur otomatis jadi array di PHP
    ];

    /** Level name without its number: "Level 2 - Berkembang" becomes "Berkembang". */
    public function getNamaPendekAttribute(): string
    {
        return preg_replace('/^Level\s*\d+\s*-\s*/', '', (string) $this->nama_level);
    }
}

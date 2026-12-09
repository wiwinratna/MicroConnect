<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pembelian extends Model
{
    use HasFactory;

    protected $table = 'pembelian';

    protected $fillable = [
        'umkm_id',
        'kode_pembelian',
        'nomor_nota',
        'tanggal',
        'supplier',
        'catatan',
        'total',
        'bukti_pembelian',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function details()
    {
        return $this->hasMany(PembelianDetail::class);
    }

    public function umkm()
    {
        return $this->belongsTo(Umkm::class);
    }

    public static function generateKode(): string
    {
        $last = self::orderByDesc('id')->first();
        $lastNum = $last ? (int) substr($last->kode_pembelian, -5) : 0;

        return 'PB-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
    }

    public function isUsed(): bool
    {
        // Locked once a purchased material was used, or a purchased product was sold, afterwards.
        $bahanIds  = $this->details()->whereNotNull('bahan_id')->pluck('bahan_id');
        $produkIds = $this->details()->whereNotNull('produk_id')->pluck('produk_id');
        if ($bahanIds->isEmpty() && $produkIds->isEmpty()) return false;

        return \App\Models\StokMutasi::where('umkm_id', $this->umkm_id)
            ->where('jenis', 'Keluar')
            ->where('created_at', '>', $this->created_at)
            ->where(fn ($q) => $q->whereIn('bahan_id', $bahanIds)->orWhereIn('produk_id', $produkIds))
            ->exists();
    }
}

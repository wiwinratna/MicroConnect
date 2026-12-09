<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PembelianDetail extends Model
{
    use HasFactory;

    protected $table = 'pembelian_detail';

    protected $fillable = [
        'pembelian_id',
        'bahan_id',
        'produk_id',
        'qty',
        'harga_beli',
        'subtotal',
    ];

    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class);
    }

    public function bahan()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_id');
    }

    /** Bought-ready product line (owner decision 2026-12-09); null for material lines. */
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /** Item name for lists and reports, whichever kind the line holds. */
    public function namaBarang(): string
    {
        return $this->produk_id
            ? ($this->produk->nama_produk ?? 'Item dihapus')
            : ($this->bahan->nama_bahan ?? 'Item dihapus');
    }

    public function satuanBarang(): ?string
    {
        return $this->produk_id ? $this->produk?->satuan : $this->bahan?->satuan;
    }
}

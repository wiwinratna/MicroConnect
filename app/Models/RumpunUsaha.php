<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Jenis usaha (business type), stored in table rumpun_usaha. Seed data: barang, jasa.
 * Admin may add new types; each type says how the inventory and production flags
 * are filled: 'selalu' (always yes), 'tanya' (asked in the form), 'tidak' (always no).
 */
class RumpunUsaha extends Model
{
    public const CARA_ISI = [
        'selalu' => 'Selalu ya',
        'tanya'  => 'Ditanyakan ke UMKM',
        'tidak'  => 'Selalu tidak',
    ];

    protected $table = 'rumpun_usaha';

    protected $fillable = ['kode', 'nama', 'deskripsi', 'persediaan', 'produksi', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'urutan' => 'integer'];

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('nama');
    }

    /** Active types in display order, for forms. */
    public static function pilihan()
    {
        return static::aktif()->urut()->get();
    }

    /** Active type codes, for validation. */
    public static function kodeAktif(): array
    {
        return static::aktif()->pluck('kode')->all();
    }

    /** Display name for a code; falls back to the code itself. */
    public static function namaDari(?string $kode): string
    {
        if (!$kode) {
            return '-';
        }

        return static::where('kode', $kode)->value('nama') ?? ucfirst($kode);
    }

    public function tanyaPersediaan(): bool
    {
        return $this->persediaan === 'tanya';
    }

    public function tanyaProduksi(): bool
    {
        return $this->produksi === 'tanya';
    }

    /**
     * Resolve [memiliki_persediaan, melakukan_produksi] from this type's settings
     * and the form answers ('0'/'1', or null when not asked).
     *
     * @return array{0:bool,1:bool}
     */
    public function flag(?string $jawabPersediaan, ?string $jawabProduksi): array
    {
        return [
            static::nilai($this->persediaan, $jawabPersediaan),
            static::nilai($this->produksi, $jawabProduksi),
        ];
    }

    private static function nilai(string $cara, ?string $jawab): bool
    {
        return match ($cara) {
            'selalu' => true,
            'tidak'  => false,
            default  => $jawab === '1',
        };
    }
}

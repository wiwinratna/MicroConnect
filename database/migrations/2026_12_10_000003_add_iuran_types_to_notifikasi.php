<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dues notices over WhatsApp (field supervisor guidance 2026-12-10: WhatsApp carries notices
 * such as dues, not chat). Two new notification types:
 * - iuran_terbit    : a new monthly bill was generated,
 * - iuran_pengingat : Admin reminds a UMKM whose bill is still unpaid.
 */
return new class extends Migration
{
    private const LAMA = ['registrasi_diterima', 'akun_aktif', 'pengajuan_ditolak', 'periode_dibuka', 'hasil_penilaian'];

    private const BARU = ['iuran_terbit', 'iuran_pengingat'];

    public function up(): void
    {
        $this->ubahEnum([...self::LAMA, ...self::BARU]);
    }

    public function down(): void
    {
        if (DB::table('notifikasi')->whereIn('jenis', self::BARU)->exists()) {
            throw new RuntimeException(
                'Rollback refused: dues notifications are already recorded. Remove those rows first if you really want to roll back.'
            );
        }

        $this->ubahEnum(self::LAMA);
    }

    private function ubahEnum(array $jenis): void
    {
        $daftar = implode(', ', array_map(fn ($j) => "'{$j}'", $jenis));

        DB::statement("ALTER TABLE notifikasi MODIFY COLUMN jenis ENUM({$daftar}) NOT NULL");
    }
};

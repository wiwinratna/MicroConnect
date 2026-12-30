<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two-way notifications with an unread count (owner decision 2026-12-24).
 * - untuk        : who reads the row, 'umkm' (as before) or 'kadin' (activity coming in),
 * - rujukan_id   : the assessment or ticket the row opens,
 * - dibaca_pada  : empty = unread; rows from before this change count as read.
 */
return new class extends Migration
{
    private const LAMA = [
        'registrasi_diterima', 'akun_aktif', 'pengajuan_ditolak', 'periode_dibuka', 'hasil_penilaian',
        'iuran_terbit', 'iuran_pengingat',
    ];

    private const BARU = [
        'pengajuan_baru', 'penilaian_dikirim', 'pendampingan_dijawab', 'tiket_masuk',
        'tiket_dibalas', 'pendampingan_selesai', 'iuran_dibayar',
    ];

    public function up(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->enum('untuk', ['umkm', 'kadin'])->default('umkm')->after('id');
            $table->unsignedBigInteger('rujukan_id')->nullable()->after('pengajuan_id');
            $table->timestamp('dibaca_pada')->nullable()->after('dikirim_pada');
            $table->index(['untuk', 'saluran', 'dibaca_pada']);
        });

        DB::table('notifikasi')->update(['dibaca_pada' => now()]);
        $this->ubahEnum([...self::LAMA, ...self::BARU]);
    }

    public function down(): void
    {
        if (DB::table('notifikasi')->whereIn('jenis', self::BARU)->exists()) {
            throw new RuntimeException(
                'Rollback refused: two-way notifications are already recorded. Remove those rows first if you really want to roll back.'
            );
        }

        $this->ubahEnum(self::LAMA);

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropIndex(['untuk', 'saluran', 'dibaca_pada']);
            $table->dropColumn(['untuk', 'rujukan_id', 'dibaca_pada']);
        });
    }

    private function ubahEnum(array $jenis): void
    {
        $daftar = implode(', ', array_map(fn ($j) => "'{$j}'", $jenis));

        DB::statement("ALTER TABLE notifikasi MODIFY COLUMN jenis ENUM({$daftar}) NOT NULL");
    }
};

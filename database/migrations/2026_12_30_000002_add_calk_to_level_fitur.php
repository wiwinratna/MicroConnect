<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the notes to the financial statements (calk + its PDF export) to the stored feature list of
 * Level 3, owner decision 2026-12-30 (FR-41). Levels with an empty list
 * keep using FeatureAccess defaults, which already include it for Level 3. Data only, no
 * schema change; down() removes the keys from every level.
 */
return new class extends Migration
{
    private const KUNCI = ['calk', 'export_calk'];

    public function up(): void
    {
        foreach (DB::table('umkm_level')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];

            if ($fitur === [] || !((int) $level->urutan === 3 || $level->kode === 'L3')) {
                continue;
            }

            DB::table('umkm_level')->where('id', $level->id)->update([
                'fitur' => json_encode(array_values(array_unique(array_merge($fitur, self::KUNCI)))),
            ]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('umkm_level')->get() as $level) {
            $fitur = json_decode($level->fitur ?? '[]', true) ?: [];

            if ($fitur === []) {
                continue;
            }

            DB::table('umkm_level')->where('id', $level->id)->update([
                'fitur' => json_encode(array_values(array_diff($fitur, self::KUNCI))),
            ]);
        }
    }
};

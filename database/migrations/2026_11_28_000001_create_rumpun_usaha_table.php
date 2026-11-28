<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business types (jenis usaha) become data so Admin can add new ones later.
 * Seed data stays barang and jasa only (owner decision 2026-11-28).
 *
 * Each type states how the inventory and production flags are filled:
 * 'selalu' (always true), 'tanya' (asked in the form), 'tidak' (always false).
 * The enum columns that held barang/jasa become plain strings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rumpun_usaha', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 100);
            $table->string('deskripsi', 255)->nullable();
            $table->enum('persediaan', ['selalu', 'tanya', 'tidak'])->default('tanya');
            $table->enum('produksi', ['selalu', 'tanya', 'tidak'])->default('tidak');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        DB::table('rumpun_usaha')->insert([
            [
                'kode' => 'barang', 'nama' => 'Barang', 'urutan' => 1, 'aktif' => true,
                'deskripsi' => 'Menjual atau membuat barang, mis. makanan, kerajinan, toko kelontong.',
                'persediaan' => 'selalu', 'produksi' => 'tanya',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'kode' => 'jasa', 'nama' => 'Jasa', 'urutan' => 2, 'aktif' => true,
                'deskripsi' => 'Menjual layanan atau keahlian, mis. bengkel, pangkas rambut, servis.',
                'persediaan' => 'tanya', 'produksi' => 'tidak',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        Schema::table('umkm', fn (Blueprint $t) => $t->string('rumpun', 30)->nullable()->change());
        Schema::table('pengajuan_pendaftaran', fn (Blueprint $t) => $t->string('rumpun', 30)->change());
        Schema::table('aturan_modul', fn (Blueprint $t) => $t->string('rumpun', 30)->change());
        Schema::table('jenis_usaha', fn (Blueprint $t) => $t->string('rumpun_bawaan', 30)->change());
    }

    public function down(): void
    {
        $lain = DB::table('rumpun_usaha')->whereNotIn('kode', ['barang', 'jasa'])->pluck('kode')->all();

        $dipakai = $lain !== [] && (
            DB::table('umkm')->whereIn('rumpun', $lain)->exists()
            || DB::table('pengajuan_pendaftaran')->whereIn('rumpun', $lain)->exists()
            || DB::table('jenis_usaha')->whereIn('rumpun_bawaan', $lain)->exists()
        );

        if ($dipakai) {
            throw new RuntimeException(
                'Rollback refused: business types other than barang/jasa are still used ('
                . implode(', ', $lain) . '). Move those records first.'
            );
        }

        DB::table('aturan_modul')->whereIn('rumpun', $lain)->delete();

        Schema::table('jenis_usaha', fn (Blueprint $t) => $t->enum('rumpun_bawaan', ['barang', 'jasa', 'ditentukan_umkm'])->change());
        Schema::table('aturan_modul', fn (Blueprint $t) => $t->enum('rumpun', ['barang', 'jasa'])->change());
        Schema::table('pengajuan_pendaftaran', fn (Blueprint $t) => $t->enum('rumpun', ['barang', 'jasa'])->change());
        Schema::table('umkm', fn (Blueprint $t) => $t->enum('rumpun', ['barang', 'jasa'])->nullable()->change());

        Schema::dropIfExists('rumpun_usaha');
    }
};

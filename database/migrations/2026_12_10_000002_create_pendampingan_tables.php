<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mentoring offers after a re-assessment (field supervisor guidance, 2026-12-10).
 *
 * - opsi_pendampingan: the list of mentoring options, managed by Admin (no delete, only
 *   deactivate). 'inti' options are recommended from tingkat_minimal upward; 'opsional'
 *   options (financial and technology literacy) are offered without being a factor.
 * - penilaian_pendampingan: the options offered on one re-assessment and what the UMKM chose.
 * - penilaian_level gets the computed level of need, its point breakdown, and the time the
 *   UMKM answered the offer (answer allowed once).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opsi_pendampingan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 100);
            $table->string('deskripsi', 255)->nullable();
            $table->enum('kelompok', ['inti', 'opsional'])->default('inti');
            $table->enum('tingkat_minimal', ['ringan', 'sedang', 'berat'])->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        $opsi = [
            ['promosi_medsos', 'Promosi media sosial', 'Membuat dan mengelola akun usaha di Instagram, TikTok, atau WhatsApp Business.', 'inti', 'ringan'],
            ['caption', 'Membuat caption menarik', 'Menulis keterangan unggahan yang membuat orang tertarik membeli.', 'inti', 'ringan'],
            ['poster', 'Poster dan konten visual', 'Membuat poster, foto produk, dan desain unggahan promosi.', 'inti', 'sedang'],
            ['live_jualan', 'Jualan lewat siaran langsung (live)', 'Berjualan lewat live TikTok, Instagram, atau marketplace.', 'inti', 'sedang'],
            ['kemasan', 'Kemasan (packaging)', 'Memperbaiki kemasan dan label produk agar lebih menarik dan aman.', 'inti', 'berat'],
            ['literasi_keuangan', 'Literasi keuangan', 'Mencatat keuangan, memisahkan uang usaha dan pribadi, membaca laporan.', 'opsional', null],
            ['literasi_teknologi', 'Literasi teknologi', 'Memakai aplikasi pencatatan, pembayaran digital, dan marketplace.', 'opsional', null],
        ];

        foreach ($opsi as $i => [$kode, $nama, $deskripsi, $kelompok, $tingkat]) {
            DB::table('opsi_pendampingan')->insert([
                'kode' => $kode, 'nama' => $nama, 'deskripsi' => $deskripsi,
                'kelompok' => $kelompok, 'tingkat_minimal' => $tingkat,
                'urutan' => $i + 1, 'aktif' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::create('penilaian_pendampingan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penilaian_id')->constrained('penilaian_level')->cascadeOnDelete();
            $table->foreignId('opsi_id')->constrained('opsi_pendampingan')->restrictOnDelete();
            $table->enum('sumber', ['sistem', 'admin'])->default('sistem');
            $table->enum('status', ['ditawarkan', 'dipilih', 'tidak_dipilih', 'selesai'])->default('ditawarkan');
            $table->timestamp('dipilih_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->unsignedBigInteger('diselesaikan_oleh')->nullable();
            $table->timestamps();

            $table->unique(['penilaian_id', 'opsi_id']);
            $table->index(['status', 'opsi_id']);
        });

        Schema::table('penilaian_level', function (Blueprint $table) {
            $table->enum('tingkat_pendampingan', ['tidak', 'ringan', 'sedang', 'berat'])->nullable()->after('tindak_lanjut_pembinaan');
            $table->json('rincian_pendampingan')->nullable()->after('tingkat_pendampingan');
            $table->timestamp('respon_pendampingan_pada')->nullable()->after('rincian_pendampingan');
        });
    }

    public function down(): void
    {
        Schema::table('penilaian_level', function (Blueprint $table) {
            $table->dropColumn(['tingkat_pendampingan', 'rincian_pendampingan', 'respon_pendampingan_pada']);
        });

        Schema::dropIfExists('penilaian_pendampingan');
        Schema::dropIfExists('opsi_pendampingan');
    }
};

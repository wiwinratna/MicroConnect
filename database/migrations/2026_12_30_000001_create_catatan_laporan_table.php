<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The UMKM's own addition to the notes of one month's financial statements (FR-41). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_id')->constrained('umkm')->cascadeOnDelete();
            $table->char('bulan', 7); // Y-m
            $table->text('isi');
            $table->timestamps();
            $table->unique(['umkm_id', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_laporan');
    }
};

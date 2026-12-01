<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Peserta tertentu yang boleh dinilai di satu form. Tidak ada baris = semua peserta (sesuai departemen). */
    public function up(): void
    {
        if (Schema::hasTable('form_penilaian_peserta')) {
            return;
        }

        Schema::create('form_penilaian_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_penilaian_id')->constrained('form_penilaian')->cascadeOnDelete();
            $table->foreignId('data_magang_id')->constrained('data_magang')->cascadeOnDelete();
            $table->unique(['form_penilaian_id', 'data_magang_id'], 'fpp_form_peserta_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_penilaian_peserta');
    }
};

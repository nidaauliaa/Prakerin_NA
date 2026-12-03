<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan halaman publik (banner, tentang perusahaan, persyaratan umum, footer) + galeri magang.
     * Selama belum ada yang disimpan, halaman publik memakai teks bawaan di App\Models\PengaturanSitus.
     */
    public function up(): void
    {
        Schema::create('pengaturan_situs', function (Blueprint $table) {
            $table->string('kunci', 80)->primary();
            $table->longText('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('galeri_magang', function (Blueprint $table) {
            $table->id();
            $table->string('path');                       // berkas di disk privat, disajikan lewat route media.publik
            $table->string('keterangan', 150)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri_magang');
        Schema::dropIfExists('pengaturan_situs');
    }
};

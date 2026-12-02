<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - Tabel penandatangan: nama, jabatan, dan gambar TTD (opsional) per orang.
     * - surat_balasan: jam induction (bisa diubah), penandatangan yang dipilih, opsi cetak gambar TTD,
     *   dan berkas surat yang SUDAH ditandatangani basah + cap (hasil scan, diunggah HRD).
     */
    public function up(): void
    {
        Schema::create('penandatangan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jabatan', 150);
            $table->string('ttd_path')->nullable();     // gambar TTD (png/jpg) di disk privat
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Penandatangan awal = yang selama ini dipakai di config/prakerin.php
        $idAwal = DB::table('penandatangan')->insertGetId([
            'nama'       => config('prakerin.surat_balasan.penandatangan', 'Bambang Sulistiyo'),
            'jabatan'    => config('prakerin.surat_balasan.jabatan', 'HC Dev. & SHE Manager'),
            'aktif'      => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('surat_balasan', function (Blueprint $table) {
            $table->string('jam_induction', 5)->default('09.00')->after('tgl_induction');
            $table->foreignId('penandatangan_id')->nullable()->after('jam_induction')
                ->constrained('penandatangan')->nullOnDelete();
            $table->boolean('cetak_ttd')->default(false)->after('penandatangan_id');

            $table->string('file_ttd_path')->nullable()->after('cetak_ttd');
            $table->string('file_ttd_nama')->nullable()->after('file_ttd_path');
            $table->timestamp('file_ttd_diunggah_pada')->nullable()->after('file_ttd_nama');
            $table->foreignId('file_ttd_diunggah_oleh')->nullable()->after('file_ttd_diunggah_pada')
                ->constrained('admins')->nullOnDelete();
        });

        DB::table('surat_balasan')->update(['penandatangan_id' => $idAwal]);
    }

    public function down(): void
    {
        Schema::table('surat_balasan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('file_ttd_diunggah_oleh');
            $table->dropConstrainedForeignId('penandatangan_id');
            $table->dropColumn(['jam_induction', 'cetak_ttd', 'file_ttd_path', 'file_ttd_nama', 'file_ttd_diunggah_pada']);
        });

        Schema::dropIfExists('penandatangan');
    }
};

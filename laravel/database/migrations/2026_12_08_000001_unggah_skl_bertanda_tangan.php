<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surat Keterangan: berkas yang SUDAH ditandatangani basah (hasil scan PDF, diunggah HRD).
     * Hanya berkas ini yang tampil/bisa diunduh di Dashboard Peserta.
     *
     * Surat yang sebelumnya berstatus "terbit" belum punya berkas bertanda tangan, jadi dikembalikan ke
     * "draft" supaya HRD mencetak, menandatangani, mengunggah, lalu menerbitkannya lagi.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('surat_keterangan', 'file_ttd_path')) {
            Schema::table('surat_keterangan', function (Blueprint $table) {
                $table->string('file_ttd_path')->nullable()->after('status');
                $table->string('file_ttd_nama')->nullable()->after('file_ttd_path');
                $table->timestamp('file_ttd_diunggah_pada')->nullable()->after('file_ttd_nama');
                $table->foreignId('file_ttd_diunggah_oleh')->nullable()->after('file_ttd_diunggah_pada')
                    ->constrained('admins')->nullOnDelete();
            });
        }

        DB::table('surat_keterangan')
            ->where('status', 'terbit')
            ->whereNull('file_ttd_path')
            ->update(['status' => 'draft', 'diterbitkan_pada' => null, 'diterbitkan_oleh' => null]);
    }

    public function down(): void
    {
        Schema::table('surat_keterangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('file_ttd_diunggah_oleh');
            $table->dropColumn(['file_ttd_path', 'file_ttd_nama', 'file_ttd_diunggah_pada']);
        });
    }
};

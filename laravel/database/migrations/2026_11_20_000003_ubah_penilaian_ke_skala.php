<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penilaian berubah dari "nilai 0-100 berbobot" menjadi "skala pilihan (mis. 1-4) + isian teks".
     * Aman dijalankan ulang: setiap kolom dicek dulu. Database yang sudah diimpor dari dump tidak terpengaruh.
     */
    public function up(): void
    {
        Schema::table('form_penilaian', function (Blueprint $table) {
            if (! Schema::hasColumn('form_penilaian', 'banner')) {
                $table->string('banner', 255)->nullable()->after('deskripsi');
            }
            if (! Schema::hasColumn('form_penilaian', 'bagian')) {
                $table->string('bagian', 150)->default('LEMBAR PENILAIAN')->after('banner');
            }
            if (! Schema::hasColumn('form_penilaian', 'skala_maks')) {
                $table->unsignedTinyInteger('skala_maks')->default(4)->after('bagian');
            }
            if (! Schema::hasColumn('form_penilaian', 'label_min')) {
                $table->string('label_min', 50)->default('KURANG')->after('skala_maks');
            }
            if (! Schema::hasColumn('form_penilaian', 'label_maks')) {
                $table->string('label_maks', 50)->default('SANGAT BAIK')->after('label_min');
            }
            if (! Schema::hasColumn('form_penilaian', 'aturan_predikat')) {
                $table->json('aturan_predikat')->nullable()->after('label_maks');
            }
        });

        Schema::table('form_penilaian_kriteria', function (Blueprint $table) {
            if (! Schema::hasColumn('form_penilaian_kriteria', 'tipe')) {
                $table->enum('tipe', ['skala', 'teks'])->default('skala')->after('keterangan');
            }
            if (! Schema::hasColumn('form_penilaian_kriteria', 'wajib')) {
                $table->boolean('wajib')->default(true)->after('tipe');
            }
        });
        if (Schema::hasColumn('form_penilaian_kriteria', 'bobot')) {
            Schema::table('form_penilaian_kriteria', fn (Blueprint $t) => $t->dropColumn('bobot'));
        }
        Schema::table('form_penilaian_kriteria', fn (Blueprint $t) => $t->string('nama', 255)->change());

        Schema::table('penilaian', function (Blueprint $table) {
            if (! Schema::hasColumn('penilaian', 'nilai_maks')) {
                $table->unsignedSmallInteger('nilai_maks')->default(0)->after('nilai_akhir');
            }
        });

        if (Schema::hasColumn('penilaian_nilai', 'bobot')) {
            Schema::table('penilaian_nilai', fn (Blueprint $t) => $t->dropColumn('bobot'));
        }
        Schema::table('penilaian_nilai', function (Blueprint $table) {
            $table->string('nama_kriteria', 255)->change();
            $table->unsignedTinyInteger('nilai')->nullable()->change();
            if (! Schema::hasColumn('penilaian_nilai', 'jawaban_teks')) {
                $table->text('jawaban_teks')->nullable()->after('nilai');
            }
        });

        Schema::table('surat_keterangan', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keterangan', 'nilai_maks')) {
                $table->unsignedSmallInteger('nilai_maks')->nullable()->after('nilai_akhir');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_keterangan', function (Blueprint $table) {
            if (Schema::hasColumn('surat_keterangan', 'nilai_maks')) {
                $table->dropColumn('nilai_maks');
            }
        });
        Schema::table('penilaian_nilai', function (Blueprint $table) {
            if (Schema::hasColumn('penilaian_nilai', 'jawaban_teks')) {
                $table->dropColumn('jawaban_teks');
            }
        });
        Schema::table('penilaian', function (Blueprint $table) {
            if (Schema::hasColumn('penilaian', 'nilai_maks')) {
                $table->dropColumn('nilai_maks');
            }
        });
        Schema::table('form_penilaian_kriteria', function (Blueprint $table) {
            foreach (['tipe', 'wajib'] as $kolom) {
                if (Schema::hasColumn('form_penilaian_kriteria', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
        Schema::table('form_penilaian', function (Blueprint $table) {
            foreach (['banner', 'bagian', 'skala_maks', 'label_min', 'label_maks', 'aturan_predikat'] as $kolom) {
                if (Schema::hasColumn('form_penilaian', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};

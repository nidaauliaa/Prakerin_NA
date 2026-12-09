<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Divisi;
use Illuminate\Database\Seeder;

/**
 * Departemen + Divisi/Section (sumber: Dept_and_Section_List.xlsx).
 * Lowongan dibuka per DIVISI/SECTION, bukan per departemen.
 *
 * Aman dijalankan berulang kali (tidak menggandakan data):
 *   php artisan db:seed --class=DepartemenDivisiSeeder
 *
 *  - Departemen yang sudah ada (nama sama, huruf besar/kecil diabaikan) dipakai ulang, jadi peserta/akun
 *    lama yang menunjuk ke departemen itu tidak terganggu. Kuota departemen tidak disentuh.
 *  - Kolom "jurusan" = kualifikasi dari Excel (dipakai mengisi "Jurusan yang diterima" saat membuat lowongan).
 */
class DepartemenDivisiSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->data() as $namaDepartemen => $sections) {
            $departemen = Departemen::whereRaw('LOWER(nama) = ?', [mb_strtolower($namaDepartemen)])->first()
                ?? Departemen::create(['nama' => $namaDepartemen]);

            foreach ($sections as [$namaSection, $jurusan]) {
                Divisi::updateOrCreate(
                    ['departemen_id' => $departemen->id, 'nama' => $namaSection],
                    ['jurusan' => $jurusan]
                );
            }
        }
    }


    /** @return array<string, array<int, array{0:string,1:string}>> departemen => [[section, jurusan], ...] */
    private function data(): array
    {
        return [
            'HC & GA' => [
                ['HC Services', 'Mahasiswa Jurusan Psikologi, Manajemen, Administrasi Bisnis, dan Ilmu Perkantoran (Minimal Semester 5)'],
                ['HC R&D', 'Mahasiswa Jurusan Psikologi dan Manajemen SDM (Minimal Semester 5)'],
                ['SHE', 'Mahasiswa Jurusan SHE dan Kesehatan Masyarakat (Minimal Semester 5)'],
                ['Administrasi GA', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
                ['Bangunan', 'Teknik Sipil, Arsitektur, dan Bangunan'],
            ],

            'SALES' => [
                ['Sales Administration', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
            ],

            'ACCOUNTING' => [
                ['Accounting Karoseri', 'Akuntansi'],
            ],

            'MARKETING' => [
                ['Marketing Promosi', 'Mahasiswa Jurusan Ilmu Komunikasi, Manajemen, DKV, Administrasi Perkantoran, Ekonomi, dan Marketing (Minimal Semester 5)'],
            ],

            'PURCHASING KAROSERI' => [
                ['Purchasing', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
            ],

            'IT' => [
                ['IT Hardware', 'TKJ (Teknik Komputer dan Jaringan)'],
                ['IT Software', 'Mahasiswa Jurusan Teknologi Informasi, Sistem Informasi, Teknik Informatika, dan Pemrograman (Minimal Semester 5)'],
            ],

            'FINANCE' => [
                ['Finance', 'Akuntansi'],
            ],

            'QUALITY KAR' => [
                ['Quality Control', 'Teknik Mesin, TKRO, dan Elektronika'],
                ['Admin QA', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
            ],

            'PRODUKSI BUS' => [
                ['Finishing Bus', 'Siswa SMK Jurusan Elektronika, Fabrikasi Logam dan Manufaktur, TBO, dan Mekatronika (Minimal Kelas XI)'],
                ['Body Bus', 'Siswa SMK Jurusan Welding, Fabrikasi Logam dan Manufaktur, Pemesinan, TBO, dan TKRO (Minimal Kelas XI)'],
            ],

            'PRODUKSI BOX' => [
                ['Body Box & HD', 'Siswa SMK Jurusan Welding, Fabrikasi Logam dan Manufaktur, Pemesinan, TBO, dan TKRO (Minimal Kelas XI)'],
                ['Cat & Putty Box & HD', 'TBO dan TKRO'],
                ['Finishing Box & HD', 'Siswa SMK Jurusan Elektronika, Fabrikasi Logam dan Manufaktur, TBO, dan Mekatronika (Minimal Kelas XI)'],
            ],

            'ENGINEERING KAROSERI' => [
                ['Admin Engineering', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
                ['Product Engineering', 'Teknik Mesin, Teknologi Rekayasa Manufaktur, dan Otomotif'],
                ['Product Development / R&D', 'Teknik Mesin, Teknologi Rekayasa Manufaktur, Otomotif, dan Desain'],
                ['Engineering Process', 'Teknik Mesin, Teknologi Rekayasa Manufaktur, Otomotif, dan Elektronika'],
                ['Sticker', 'DKV, TBO, dan Otomotif'],
                ['Admin Maintenance', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
                ['Maintenance / PS', 'Teknik Mesin, Otomotif, Teknologi Rekayasa Manufaktur, Mekatronika, dan Elektronika'],
            ],

            'PPID' => [
                ['Gudang Logistik', 'Semua Jurusan'],
                ['Gudang Kaca', 'Semua Jurusan'],
            ],

            'PRODUKSI MINIBUS' => [
                ['Finishing Minibus', 'Siswa SMK Jurusan Elektronika, Fabrikasi Logam dan Manufaktur, TBO, dan Mekatronika (Minimal Kelas XI)'],
                ['Body Minibus', 'Siswa SMK Jurusan Welding, Fabrikasi Logam dan Manufaktur, Pemesinan, TBO, dan TKRO (Minimal Kelas XI)'],
            ],

            'COMPONENT KAROSERI' => [
                ['Komponen', 'Siswa SMK Jurusan Pemesinan, Teknik Fabrikasi Logam dan Manufaktur, Mekatronika, TBO, dan TKRO (Minimal Kelas XI)'],
                ['Fiber', 'Siswa SMK Jurusan Welding dan TKRO (Minimal Kelas XI)'],
                ['Admin', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
                ['Admin Fiber', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
                ['Vacuum / Furniture', 'Furniture dan TKRO'],
                ['Interior', 'Welding, TKRO, dan Fabrikasi Logam dan Manufaktur'],
            ],

            'PRODUKSI STAMPING' => [
                ['Produksi', 'Siswa SMK Jurusan Welding, Pemesinan, Fabrikasi Logam dan Manufaktur, TBO, dan TKR (Minimal Kelas XI)'],
            ],

            'TOOLING' => [
                ['Tool Design', 'Teknik Mesin, Teknologi Rekayasa Manufaktur, dan Otomotif'],
                ['Maintenance Die', 'Teknik Mesin, Teknologi Rekayasa Manufaktur, dan Otomotif'],
            ],

            'PLANT SERVICE' => [
                ['Plant Service Stamping', 'Siswa SMK Jurusan Pemesinan, Teknik Fabrikasi Logam dan Manufaktur, Mekatronika, dan TKRO (Minimal Kelas XI)'],
                ['Administrasi PS', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
            ],

            'PPICD STAMPING' => [
                ['PPC Stamping', 'Siswa SMK Jurusan Pemesinan, Teknik Fabrikasi Logam dan Manufaktur, Mekatronika, dan TKRO (Minimal Kelas XI)'],
            ],

            'COMMERCIAL' => [
                ['Trailer', 'TKRO dan Welding'],
                ['Sales & Marketing Trailer', 'Administrasi Perkantoran dan Akuntansi (Minimal Kelas XI)'],
            ],

            'QUALITY STT' => [
                ['Quality', 'Teknik Mesin dan Teknik Industri'],
            ],
        ];
    }
}

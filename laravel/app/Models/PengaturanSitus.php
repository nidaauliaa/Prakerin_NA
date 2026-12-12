<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan teks & gambar halaman publik, disimpan sebagai pasangan kunci-nilai.
 * Nilai yang belum pernah disimpan admin memakai DEFAULT di bawah (sama dengan teks lama di halaman),
 * jadi tampilan publik tidak berubah sebelum admin mengubahnya.
 */
class PengaturanSitus extends Model
{
    protected $table = 'pengaturan_situs';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['kunci', 'nilai'];

    public const DEFAULT = [
        // Banner (hero)
        'banner.badge'       => 'New Armada',
        'banner.judul_awal'  => "Let's build your future with us",
        'banner.judul_biru'  => 'Start your career',
        'banner.judul_merah' => 'with New Armada',
        'banner.subjudul'    => 'Together we are strong. Program Prakerin & Magang Industri PT Mekar Armada Jaya.',
        'banner.tombol'      => 'Lihat Lowongan Tersedia',
        'banner.gambar'      => null,

        // Tentang perusahaan
        'tentang.label'     => 'TENTANG PERUSAHAAN',
        'tentang.judul'     => 'Merintis keunggulan industri selama lima dekade.',
        'tentang.deskripsi' => "Sebagai holding management dari New Armada Group (NAG), PT Mekar Armada Jaya (MAJ) berkomitmen melakukan penyelarasan di semua anak perusahaan dalam lingkup berbagai aspek bisnis, pengelolaan sumber daya manusia, portofolio bisnis, dan lain-lain.\n\nIni merupakan tantangan menarik sekaligus berprospek tinggi mengingat New Armada Group memiliki kepemilikan saham di berbagai perusahaan yang bergerak di bidang manufaktur, trading automotive, keuangan dan perbankan, serta beberapa bidang lainnya.",
        'tentang.foto'      => null,

        // Persyaratan umum (halaman beranda + popup saat melamar)
        'persyaratan.judul' => 'PERSYARATAN UMUM',
        'persyaratan.butir' => [
            'Siswa SMK minimal kelas XI / Mahasiswa minimal semester 5',
            'Minimal durasi prakerin 3 bulan (tidak terganggu jadwal kuliah/sekolah)',
            'Bersedia magang/prakerin On Site di Magelang (5 hari kerja)',
            'Bersedia magang/prakerin Unpaid (tidak dapat uang saku)',
            'Bersedia membuat BPJS Ketenagakerjaan',
        ],

        // Galeri
        'galeri.label' => 'DOKUMENTASI',
        'galeri.judul' => 'Galeri Magang',

        // Footer
        'footer.deskripsi' => 'Mekar Armada Jaya — mempelopori inovasi industri karoseri dan komponen otomotif Indonesia.',
        'footer.whatsapp'  => '+6281217609906',
        'footer.email'     => 'prakerin.maj@gmail.com',
        'footer.linkedin'  => 'https://www.linkedin.com/company/pt.-mekar-armada-jaya',
        'footer.instagram' => 'https://www.instagram.com/newarmada.official/',
        'footer.youtube'   => 'https://www.youtube.com/@NewArmadaKaroseri',
        'footer.alamat'    => 'Jl. Mayjen Bambang Soegeng No.7, Kedungdowo, Mertoyudan, Kec. Mertoyudan, Kabupaten Magelang, Jawa Tengah 56172.',
        'footer.hak_cipta' => '© 2026 New Armada. Seluruh hak cipta dilindungi.',
        'footer.tagline'   => 'Program Magang & Prakerin Industri',
    ];

    private static ?array $memo = null;

    /** Semua pengaturan (bawaan + yang disimpan admin), 1 query per request. */
    public static function semua(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $hasil = self::DEFAULT;

        try {
            foreach (self::query()->get(['kunci', 'nilai']) as $baris) {
                if (! array_key_exists($baris->kunci, self::DEFAULT)) {
                    continue;
                }
                $hasil[$baris->kunci] = is_array(self::DEFAULT[$baris->kunci])
                    ? (json_decode((string) $baris->nilai, true) ?: self::DEFAULT[$baris->kunci])
                    : $baris->nilai;
            }
        } catch (\Throwable $e) {
            // Tabel belum dimigrasi: tampilkan teks bawaan saja, halaman publik tetap jalan.
        }

        return self::$memo = $hasil;
    }

    public static function ambil(string $kunci): mixed
    {
        return self::semua()[$kunci] ?? null;
    }

    /** Simpan beberapa pengaturan sekaligus. Hanya kunci yang dikenal yang diterima. */
    public static function simpan(array $pasangan): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            if (! array_key_exists($kunci, self::DEFAULT)) {
                continue;
            }
            self::updateOrCreate(['kunci' => $kunci], [
                'nilai' => is_array($nilai) ? json_encode(array_values($nilai), JSON_UNESCAPED_UNICODE) : $nilai,
            ]);
        }
        self::$memo = null;
    }

    /** Alamat gambar yang disajikan publik (tanpa symlink storage), atau null kalau belum ada. */
    public static function urlGambar(?string $path): ?string
    {
        return $path ? route('media.publik', ['berkas' => basename($path)]) : null;
    }

    /** Teks beberapa paragraf (dipisah baris kosong) -> array paragraf. */
    public static function paragraf(?string $teks): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', (string) $teks))));
    }
}

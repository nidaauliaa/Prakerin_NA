<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GaleriMagang;
use App\Models\PengaturanSitus;
use App\Services\GambarPublik;
use Illuminate\Http\Request;

/** Pengaturan halaman publik: banner, tentang perusahaan, persyaratan umum, galeri magang, footer. */
class PengaturanSitusController extends Controller
{
    private const TAB = ['banner', 'tentang', 'persyaratan', 'galeri', 'footer'];

    private const ATURAN_GAMBAR = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    private const PESAN_GAMBAR = [
        'image'    => 'Berkas harus berupa gambar.',
        'mimes'    => 'Gambar harus berformat JPG, PNG, atau WEBP.',
        'max'      => 'Ukuran gambar maksimal 4 MB.',
        'uploaded' => 'Gambar gagal diunggah (ukuran maksimal 4 MB).',
    ];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'banner';

        return view('admin.pengaturan.index', [
            'tab'    => $tab,
            's'      => PengaturanSitus::semua(),
            'galeri' => GaleriMagang::terurut()->get(),
        ]);
    }

    public function banner(Request $request)
    {
        $d = $request->validate([
            'badge'       => ['required', 'string', 'max:60'],
            'judul_awal'  => ['required', 'string', 'max:120'],
            'judul_biru'  => ['nullable', 'string', 'max:80'],
            'judul_merah' => ['nullable', 'string', 'max:80'],
            'subjudul'    => ['nullable', 'string', 'max:250'],
            'tombol'      => ['required', 'string', 'max:40'],
            'gambar'      => self::ATURAN_GAMBAR,
        ], self::PESAN_GAMBAR);

        $simpan = [];
        foreach (['badge', 'judul_awal', 'judul_biru', 'judul_merah', 'subjudul', 'tombol'] as $k) {
            $simpan["banner.$k"] = (string) ($d[$k] ?? '');
        }
        $simpan['banner.gambar'] = $this->gantiGambar($request, 'gambar', 'banner.gambar', 1920);

        PengaturanSitus::simpan($simpan);

        return $this->selesai('banner', 'Banner diperbarui.');
    }

    public function tentang(Request $request)
    {
        $d = $request->validate([
            'label'     => ['required', 'string', 'max:60'],
            'judul'     => ['required', 'string', 'max:160'],
            'deskripsi' => ['required', 'string', 'max:3000'],
            'foto'      => self::ATURAN_GAMBAR,
        ], self::PESAN_GAMBAR);

        PengaturanSitus::simpan([
            'tentang.label'     => $d['label'],
            'tentang.judul'     => $d['judul'],
            'tentang.deskripsi' => $d['deskripsi'],
            'tentang.foto'      => $this->gantiGambar($request, 'foto', 'tentang.foto', 1400),
        ]);

        return $this->selesai('tentang', 'Tentang perusahaan diperbarui.');
    }

    public function persyaratan(Request $request)
    {
        $d = $request->validate([
            'judul'   => ['required', 'string', 'max:60'],
            'butir'   => ['required', 'array', 'max:20'],
            'butir.*' => ['nullable', 'string', 'max:300'],
        ], [
            'butir.required' => 'Tambahkan minimal satu persyaratan.',
            'butir.max'      => 'Maksimal 20 butir persyaratan.',
            'butir.*.max'    => 'Satu butir persyaratan maksimal 300 karakter.',
        ]);

        $butir = array_values(array_filter(array_map('trim', $d['butir']), fn ($b) => $b !== ''));
        if (! $butir) {
            return back()->withInput()->withErrors(['butir' => 'Tambahkan minimal satu persyaratan.']);
        }

        PengaturanSitus::simpan(['persyaratan.judul' => $d['judul'], 'persyaratan.butir' => $butir]);

        return $this->selesai('persyaratan', 'Persyaratan umum diperbarui. Perubahan juga tampil di popup saat pelamar mengirim lamaran.');
    }

    public function footer(Request $request)
    {
        // Link media sosial: harus alamat lengkap berawalan http:// atau https://
        $link = ['nullable', 'url', 'max:255', 'regex:/^https?:\/\//i'];

        $d = $request->validate([
            'deskripsi' => ['required', 'string', 'max:300'],
            'whatsapp'  => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\s\-()]+$/'],
            'email'     => ['nullable', 'email', 'max:120'],
            'linkedin'  => $link,
            'instagram' => $link,
            'youtube'   => $link,
            'alamat'    => ['nullable', 'string', 'max:300'],
            'hak_cipta' => ['required', 'string', 'max:150'],
            'tagline'   => ['nullable', 'string', 'max:120'],
        ], [
            'whatsapp.regex'  => 'Nomor WhatsApp hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'email.email'     => 'Format email tidak valid.',
            'linkedin.url'    => 'Link LinkedIn harus alamat lengkap, mis. https://www.linkedin.com/company/nama.',
            'linkedin.regex'  => 'Link LinkedIn harus diawali http:// atau https://.',
            'instagram.url'   => 'Link Instagram harus alamat lengkap, mis. https://www.instagram.com/nama.',
            'instagram.regex' => 'Link Instagram harus diawali http:// atau https://.',
            'youtube.url'     => 'Link YouTube harus alamat lengkap, mis. https://www.youtube.com/@nama.',
            'youtube.regex'   => 'Link YouTube harus diawali http:// atau https://.',
        ]);

        $simpan = [];
        foreach (['deskripsi', 'whatsapp', 'email', 'linkedin', 'instagram', 'youtube', 'alamat', 'hak_cipta', 'tagline'] as $k) {
            $simpan["footer.$k"] = (string) ($d[$k] ?? '');
        }
        PengaturanSitus::simpan($simpan);

        return $this->selesai('footer', 'Footer diperbarui.');
    }

    // ---- Galeri ----

    public function galeriJudul(Request $request)
    {
        $d = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'judul' => ['required', 'string', 'max:100'],
        ]);

        PengaturanSitus::simpan(['galeri.label' => $d['label'], 'galeri.judul' => $d['judul']]);

        return $this->selesai('galeri', 'Judul galeri diperbarui.');
    }

    public function galeriTambah(Request $request)
    {
        $request->validate([
            'foto'   => ['required', 'array', 'max:12'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'foto.required' => 'Pilih minimal satu foto.',
            'foto.max'      => 'Maksimal 12 foto sekali unggah.',
            'foto.*.image'  => 'Semua berkas harus berupa gambar.',
            'foto.*.mimes'  => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.*.max'    => 'Ukuran tiap foto maksimal 4 MB.',
            'foto.*.uploaded' => 'Ada foto yang gagal diunggah (ukuran maksimal 4 MB per foto).',
        ]);

        $urutan = (int) GaleriMagang::max('urutan');
        foreach ($request->file('foto') as $berkas) {
            GaleriMagang::create(['path' => GambarPublik::simpan($berkas, 1600), 'urutan' => ++$urutan]);
        }

        return $this->selesai('galeri', count($request->file('foto')) . ' foto ditambahkan ke galeri.');
    }

    public function galeriUbah(Request $request, GaleriMagang $galeri)
    {
        $d = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:150'],
            'urutan'     => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $galeri->update(['keterangan' => $d['keterangan'] ?: null, 'urutan' => $d['urutan']]);

        return $this->selesai('galeri', 'Foto galeri diperbarui.');
    }

    public function galeriHapus(GaleriMagang $galeri)
    {
        GambarPublik::hapus($galeri->path);
        $galeri->delete();

        return $this->selesai('galeri', 'Foto dihapus dari galeri.');
    }

    // ---- util ----

    /** Ganti / hapus gambar tunggal (banner, foto perusahaan). Mengembalikan path yang berlaku. */
    private function gantiGambar(Request $request, string $field, string $kunci, int $lebar): ?string
    {
        $lama = PengaturanSitus::ambil($kunci);

        if ($request->hasFile($field)) {
            $baru = GambarPublik::simpan($request->file($field), $lebar);
            GambarPublik::hapus($lama);
            return $baru;
        }

        if ($request->boolean("hapus_$field")) {
            GambarPublik::hapus($lama);
            return null;
        }

        return $lama;
    }

    private function selesai(string $tab, string $pesan)
    {
        return redirect()->route('admin.pengaturan.index', ['tab' => $tab])->with('sukses', $pesan);
    }
}

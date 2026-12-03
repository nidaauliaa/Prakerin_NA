<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/** Menyajikan gambar halaman publik (banner, foto perusahaan, galeri) dari disk privat, tanpa symlink storage. */
class MediaPublikController extends Controller
{
    public function tampil(string $berkas)
    {
        $path = 'publik/' . basename($berkas);   // basename: tidak bisa keluar dari folder publik/
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=2592000, immutable',   // nama berkas acak -> aman di-cache lama
        ]);
    }
}

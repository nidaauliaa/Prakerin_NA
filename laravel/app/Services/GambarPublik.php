<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan gambar untuk halaman publik di disk privat (folder publik/), dengan nama acak.
 * Gambar besar (foto HP) diperkecil dulu supaya halaman beranda tetap ringan. Kalau GD tidak tersedia
 * atau formatnya tidak bisa diproses, berkas disimpan apa adanya.
 * Penyajiannya lewat route media.publik (tidak perlu symlink storage di hosting).
 */
class GambarPublik
{
    public static function simpan(UploadedFile $berkas, int $lebarMaks = 1600): string
    {
        $ext  = strtolower($berkas->getClientOriginalExtension() ?: $berkas->extension() ?: 'jpg');
        $ext  = $ext === 'jpeg' ? 'jpg' : $ext;
        $nama = Str::random(32) . '.' . $ext;
        $path = 'publik/' . $nama;

        $isi = self::perkecil($berkas->getRealPath(), $ext, $lebarMaks);
        if ($isi !== null) {
            Storage::disk('local')->put($path, $isi);
        } else {
            Storage::disk('local')->putFileAs('publik', $berkas, $nama);
        }

        return $path;
    }

    public static function hapus(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private static function perkecil(string $file, string $ext, int $lebarMaks): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        try {
            $img = match ($ext) {
                'jpg'  => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file) : false,
                'png'  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($file) : false,
                'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
                default => false,
            };
            if (! $img) {
                return null;
            }

            // Putar sesuai orientasi EXIF (foto dari HP)
            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file);
                $putar = match ($exif['Orientation'] ?? 1) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
                if ($putar !== 0 && ($rot = imagerotate($img, $putar, 0))) {
                    imagedestroy($img);
                    $img = $rot;
                }
            }

            $w = imagesx($img);
            $h = imagesy($img);
            if ($w > $lebarMaks) {
                $baru = imagescale($img, $lebarMaks, (int) round($h * $lebarMaks / $w));
                if ($baru) {
                    imagedestroy($img);
                    $img = $baru;
                }
            }

            ob_start();
            if ($ext === 'png') {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                imagepng($img, null, 6);
            } elseif ($ext === 'webp') {
                imagewebp($img, null, 82);
            } else {
                imagejpeg($img, null, 82);
            }
            $isi = ob_get_clean();
            imagedestroy($img);

            return $isi !== false && $isi !== '' ? $isi : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}

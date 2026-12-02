<?php

namespace App\Services;

use App\Models\SuratBalasan;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Membuat PDF Surat Balasan Ijin Prakerin memakai dompdf (untuk HRD: dicetak/diunduh lalu ditandatangani
 * basah + cap, kemudian hasil scan-nya diunggah kembali lewat admin).
 * Library ada di laravel/lib/dompdf (rilis bawaan dompdf, sudah lengkap dengan dependensinya),
 * jadi tidak perlu `composer require` di hosting.
 *
 * Format mengikuti dokumen Word aslinya: A4, margin kiri/kanan 3,175 cm, atas/bawah 2,54 cm, font 10 pt.
 * Verdana tidak tersedia di dompdf; DejaVu Sans (bawaan dompdf) adalah padanan terdekatnya.
 */
class SuratBalasanPdf
{
    public static function output(SuratBalasan $surat): string
    {
        require_once base_path('lib/dompdf/autoload.inc.php');

        $surat->loadMissing('lamaran', 'penandatangan');

        $cache = storage_path('framework/dompdf');
        if (! is_dir($cache)) {
            @mkdir($cache, 0775, true);
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', base_path());
        $options->set('tempDir', is_writable($cache) ? $cache : sys_get_temp_dir());
        $options->set('fontCache', is_writable($cache) ? $cache : sys_get_temp_dir());

        // Gambar TTD hanya dicetak kalau HRD mencentang opsinya (default: kosong, karena TTD basah + cap).
        $ttd = $surat->cetak_ttd ? $surat->penandatangan?->ttdDataUri() : null;

        $html = view('surat.balasan-prakerin', [
            'surat'        => $surat,
            'lamaran'      => $surat->lamaran,
            'kota'         => config('prakerin.surat_balasan.kota', 'Magelang'),
            'penandatangan' => $surat->dataPenandatangan(),
            'ttdUri'       => $ttd,
            'tanggal'      => fn ($d) => SuratBalasan::tanggalIndonesia($d),
        ])->render();

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    /** Respons unduhan (attachment) atau tampil di tab baru (inline) untuk pratinjau admin. */
    public static function respons(SuratBalasan $surat, bool $inline = false): Response
    {
        $nama = 'Surat-Balasan-Prakerin-' . (Str::slug($surat->lamaran->nama) ?: 'peserta') . '.pdf';

        return response(self::output($surat), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $nama . '"',
        ]);
    }
}

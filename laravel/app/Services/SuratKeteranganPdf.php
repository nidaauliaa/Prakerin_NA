<?php

namespace App\Services;

use App\Models\SuratKeterangan;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** PDF Surat Keterangan selesai prakerin (dompdf bawaan di laravel/lib/dompdf, sama seperti Surat Balasan). */
class SuratKeteranganPdf
{
    public static function output(SuratKeterangan $surat): string
    {
        require_once base_path('lib/dompdf/autoload.inc.php');

        $surat->loadMissing('dataMagang');

        $cache = storage_path('framework/dompdf');
        if (! is_dir($cache)) {
            @mkdir($cache, 0775, true);
        }

        // Folder font dompdf = folder cache yang bisa ditulis (font Verdana didaftarkan ke sini otomatis).
        $tulis = is_writable($cache) ? $cache : sys_get_temp_dir();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $options->set('chroot', base_path());
        $options->set('tempDir', $tulis);
        $options->set('fontCache', $tulis);
        $options->set('fontDir', $tulis);

        $html = view('surat.keterangan-prakerin', [
            'surat'   => $surat,
            'cfg'     => config('prakerin.surat_keterangan'),
            'tanggal' => fn ($d) => SuratKeterangan::tanggalIndonesia($d),
        ])->render();

        $pdf = new Dompdf($options);
        self::daftarkanVerdana($pdf);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    /**
     * Daftarkan font Verdana dari resources/fonts (verdana.ttf, verdanab.ttf, opsional verdanai.ttf & verdanaz.ttf).
     * Font Verdana milik Microsoft sehingga tidak disertakan di proyek: salin dari C:\Windows\Fonts.
     * Bila berkasnya belum ada, PDF memakai Helvetica (lihat font-family di surat.keterangan-prakerin).
     */
    private static function daftarkanVerdana(Dompdf $pdf): void
    {
        $dir = base_path('resources/fonts');
        if (! is_dir($dir)) {
            logger()->warning('Font Verdana tidak ditemukan: folder resources/fonts belum ada. PDF memakai Helvetica.');
            return;
        }

        // Nama berkas dicocokkan tanpa membedakan huruf besar/kecil (hosting Linux membedakannya).
        $ada = [];
        foreach (scandir($dir) ?: [] as $nama) {
            $ada[strtolower($nama)] = $nama;
        }

        $gaya = [
            'normal'      => ['verdana.ttf',  'normal', 'normal'],
            'bold'        => ['verdanab.ttf', 'bold',   'normal'],
            'italic'      => ['verdanai.ttf', 'normal', 'italic'],
            'bold_italic' => ['verdanaz.ttf', 'bold',   'italic'],
        ];

        if (! isset($ada['verdana.ttf'])) {
            logger()->warning('Font Verdana tidak ditemukan: resources/fonts/verdana.ttf belum ada. PDF memakai Helvetica.');
            return;
        }

        $fm        = $pdf->getFontMetrics();
        $terdaftar = $fm->getFontFamilies()['verdana'] ?? [];

        foreach ($gaya as $kunci => [$berkas, $berat, $miring]) {
            if (isset($terdaftar[$kunci]) || ! isset($ada[$berkas])) {
                continue;
            }
            $fm->registerFont(
                ['family' => 'verdana', 'weight' => $berat, 'style' => $miring],
                str_replace('\\', '/', $dir . '/' . $ada[$berkas])
            );
        }
    }

    public static function respons(SuratKeterangan $surat, bool $inline = false): Response
    {
        $nama = 'Surat-Keterangan-Prakerin-' . (Str::slug($surat->dataMagang->nama) ?: 'peserta') . '.pdf';

        return response(self::output($surat), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $nama . '"',
        ]);
    }
}

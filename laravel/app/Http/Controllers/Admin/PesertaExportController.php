<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMagang;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Download database peserta magang sebagai Excel, dengan susunan kolom yang sama seperti file
 * "SHARE DATABASE" (STATUS, NIS/NIM, NAMA, NILAI EVALUASI, ... NIK KTP/KK).
 * Kolom yang belum punya data di sistem (BPJS, MOU, KTM, dst.) tetap ada dan dibiarkan kosong supaya bisa diisi di Excel.
 * Dua kolom tambahan di ujung kanan (JENJANG, UUID) membuat file ini bisa langsung di-import ulang.
 */
class PesertaExportController extends Controller
{
    private const JUDUL = [
        'NO', 'STATUS', 'NIS/NIM', 'NAMA', 'NILAI EVALUASI', '', 'JML', 'KEMAMPUAN/SKILL', 'TGL_PENGAJUAN', 'L/P',
        'TGL_MULAI', 'TGL_SELESAI', 'KET', 'UNIV/SEKOLAH', 'ADA MOU', 'MASA BERLAKU', 'PRODI', 'TEMPAT PRAKERIN',
        'PINDAH DARI', 'DEPARTEMEN', 'DIVISI', 'NO BPJS', 'BPJS', 'KTM/KTS', 'RAPID TEST NEGATIF/VAKSIN',
        'PENERBITAN SURAT SELESAI MAGANG', 'PEMUSNAHAN BERKAS', 'NIK KTP/KK',
        'JENJANG', 'UUID',
    ];

    // Kolom (1-based) yang berisi tanggal / teks murni (nol di depan dan angka panjang tidak boleh berubah).
    private const KOLOM_TANGGAL = [9, 11, 12, 26];
    private const KOLOM_TEKS = [3, 22, 28];

    public function download(Request $r)
    {
        $v = $r->validate([
            'status' => 'nullable|in:semua,aktif,arsip',
            'q' => 'nullable|string|max:100',
            'departemen_id' => 'nullable|integer',
            'tipe' => 'nullable|string|max:20',
        ]);

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        DataMagang::tandaiSelesai();

        $cakupan = $v['status'] ?? 'semua';

        $data = DataMagang::with(['departemen', 'suratKeterangan', 'penilaian:id,data_magang_id,nilai_akhir,predikat'])
            ->when($cakupan === 'aktif', fn ($x) => $x->aktif())
            ->when($cakupan === 'arsip', fn ($x) => $x->tidakAktif())
            ->when($v['q'] ?? null, function ($x, $q) {
                $x->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nis_nim', 'like', "%{$q}%"));
            })
            ->when($v['departemen_id'] ?? null, fn ($x, $id) => $x->where('departemen_id', $id))
            ->when($v['tipe'] ?? null, fn ($x, $t) => $x->where('tipe_magang', $t))
            ->orderBy('nama')
            ->get();

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Database');
        $jumlahKolom = count(self::JUDUL);
        $kolomAkhir = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($jumlahKolom);

        $sheet->fromArray(self::JUDUL, null, 'A1');
        $sheet->mergeCells('E1:F1');

        $baris = 2;
        foreach ($data as $i => $d) {
            $surat = $d->suratKeterangan;
            $nilai = $surat?->nilai_akhir ?? ($d->penilaian->isNotEmpty() ? round($d->penilaian->avg('nilai_akhir'), 2) : null);
            $predikat = $surat?->predikat ?: $d->penilaian->pluck('predikat')->filter()->last();
            $jml = $surat?->jumlah_penilaian ?: ($d->penilaian->count() ?: null);

            $nilaiSel = [
                $i + 1,
                $d->status_magang,
                $d->nis_nim,
                $d->nama,
                $nilai,
                $predikat,
                $jml,
                null,
                $d->created_at,
                $d->jenis_kelamin,
                $d->tgl_mulai,
                $d->tgl_selesai,
                $d->keterangan,
                $d->asal_sekolah,
                null,
                $d->periode_magang,
                $d->jurusan,
                $d->tempat_prakerin,
                null,
                $d->departemen?->nama,
                $d->divisi,
                null, null, null, null,
                $surat?->diterbitkan_pada ? $surat->tanggal_surat : null,
                null,
                $d->no_ktp,
                $d->tipe_magang ? strtoupper($d->tipe_magang) : null,
                $d->uuid,
            ];

            foreach ($nilaiSel as $k => $isi) {
                $kol = $k + 1;
                if ($isi === null || $isi === '') {
                    continue;
                }
                $sel = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($kol).$baris;

                if (in_array($kol, self::KOLOM_TANGGAL, true) && $isi instanceof \DateTimeInterface) {
                    $sheet->setCellValue($sel, TanggalExcel::PHPToExcel($isi));
                    $sheet->getStyle($sel)->getNumberFormat()->setFormatCode('d mmmm yyyy');
                } elseif (in_array($kol, self::KOLOM_TEKS, true)) {
                    $sheet->setCellValueExplicit($sel, (string) $isi, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($sel, $isi instanceof \DateTimeInterface ? $isi->format('d/m/Y') : $isi);
                }
            }
            $baris++;
        }

        $akhir = max($baris - 1, 1);

        // Tampilan: judul tebal berlatar abu, garis tipis, baris pertama dibekukan, filter otomatis.
        $sheet->getStyle("A1:{$kolomAkhir}1")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle("A1:{$kolomAkhir}{$akhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D1D5DB');
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->freezePane('E2');
        $sheet->setAutoFilter("A1:{$kolomAkhir}{$akhir}");

        foreach (range(1, $jumlahKolom) as $kol) {
            $sheet->getColumnDimensionByColumn($kol)->setWidth(match (true) {
                $kol === 1 => 6,
                in_array($kol, [4, 14, 17, 18, 26], true) => 32,
                $kol === 30 => 38,
                default => 16,
            });
        }

        $nama = 'database-peserta-magang-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

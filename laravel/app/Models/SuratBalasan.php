<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratBalasan extends Model
{
    protected $table = 'surat_balasan';

    protected $fillable = [
        'lamaran_id', 'nomor_surat', 'tanggal_surat', 'ditujukan_kepada',
        'tgl_pengajuan', 'media_pengajuan', 'tgl_mulai', 'tgl_selesai',
        'tgl_induction', 'jam_induction', 'penandatangan_id', 'cetak_ttd', 'dibuat_oleh',
        'file_ttd_path', 'file_ttd_nama', 'file_ttd_diunggah_pada', 'file_ttd_diunggah_oleh',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tgl_pengajuan' => 'date',
        'tgl_mulai'     => 'date',
        'tgl_selesai'   => 'date',
        'tgl_induction' => 'date',
        'cetak_ttd'     => 'boolean',
        'file_ttd_diunggah_pada' => 'datetime',
    ];

    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class, 'lamaran_id');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Penandatangan::class, 'penandatangan_id');
    }

    /** Surat yang sudah ditandatangani basah + cap dan diunggah HRD (inilah yang diunduh pelamar). */
    public function sudahDiunggah(): bool
    {
        return filled($this->file_ttd_path);
    }

    /** Nama & jabatan penandatangan; kalau belum dipilih, memakai nilai bawaan di config. */
    public function dataPenandatangan(): array
    {
        return [
            'nama'    => $this->penandatangan?->nama ?? config('prakerin.surat_balasan.penandatangan'),
            'jabatan' => $this->penandatangan?->jabatan ?? config('prakerin.surat_balasan.jabatan'),
        ];
    }

    /** Jam induction dalam format "09.00" (menerima "9:00", "09.00", dst). */
    public static function normalisasiJam(?string $jam): string
    {
        if (! $jam || ! preg_match('/^(\d{1,2})[.:](\d{2})$/', trim($jam), $m)) {
            return (string) config('prakerin.surat_balasan.jam_induction', '09.00');
        }

        return sprintf('%02d.%s', (int) $m[1], $m[2]);
    }

    /** "Senin, 1 Desember 2026 pukul 09.00 WIB" (untuk notifikasi pelamar). */
    public function waktuOnboarding(): string
    {
        return $this->tgl_induction->copy()->locale('id')->translatedFormat('l, j F Y')
            . ' pukul ' . ($this->jam_induction ?: '09.00') . ' WIB';
    }

    /** Contoh: 045/PRAKERIN/HCD/MAJ/XI/2026 (bulan romawi, mengikuti tanggal surat). */
    public function nomorLengkap(): string
    {
        return sprintf(
            '%s/%s/%s/%d',
            $this->nomor_surat,
            config('prakerin.surat_balasan.kode_nomor', 'PRAKERIN/HCD/MAJ'),
            self::ROMAWI[$this->tanggal_surat->month],
            $this->tanggal_surat->year
        );
    }

    /** "11 November 2026" */
    public static function tanggalIndonesia(Carbon $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }
}

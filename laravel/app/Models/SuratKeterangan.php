<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeterangan extends Model
{
    protected $table = 'surat_keterangan';

    protected $fillable = [
        'data_magang_id', 'nomor_surat', 'tanggal_surat', 'penempatan', 'tgl_mulai', 'tgl_selesai',
        'nilai_akhir', 'nilai_maks', 'predikat', 'jumlah_penilaian', 'status', 'diterbitkan_pada', 'diterbitkan_oleh',
        'file_ttd_path', 'file_ttd_nama', 'file_ttd_diunggah_pada', 'file_ttd_diunggah_oleh',
    ];

    protected $casts = [
        'tanggal_surat'    => 'date',
        'tgl_mulai'        => 'date',
        'tgl_selesai'      => 'date',
        'diterbitkan_pada' => 'datetime',
        'file_ttd_diunggah_pada' => 'datetime',
        'nilai_akhir'      => 'float',
    ];

    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function dataMagang(): BelongsTo
    {
        return $this->belongsTo(DataMagang::class, 'data_magang_id');
    }

    public function terbit(): bool
    {
        return $this->status === 'terbit';
    }

    /** Sudah ada hasil scan surat yang ditandatangani basah (diunggah HRD). */
    public function sudahDiunggah(): bool
    {
        return filled($this->file_ttd_path);
    }

    /** Yang boleh dilihat peserta: diterbitkan HRD DAN berkas bertanda tangan sudah ada. */
    public function tayang(): bool
    {
        return $this->terbit() && $this->sudahDiunggah();
    }

    /** Syarat terbit: nomor, tanggal, penempatan, periode, dan nilai sudah ada. */
    public function lengkap(): bool
    {
        return filled($this->nomor_surat) && $this->tanggal_surat && filled($this->penempatan)
            && $this->tgl_mulai && $this->tgl_selesai && $this->nilai_akhir !== null;
    }

    /** Contoh: 045/HCD/MAJ/PRAKERIN/XI/2026 (bulan romawi mengikuti tanggal surat). */
    public function nomorLengkap(): string
    {
        $tgl = $this->tanggal_surat ?? today();

        return sprintf(
            '%s/%s/%s/%d',
            $this->nomor_surat,
            config('prakerin.surat_keterangan.kode_nomor', 'HCD/MAJ/PRAKERIN'),
            self::ROMAWI[$tgl->month],
            $tgl->year
        );
    }

    /** "SANGAT BAIK (34/40)" */
    public function teksNilai(): string
    {
        $nilai = rtrim(rtrim(number_format((float) $this->nilai_akhir, 2, ',', '.'), '0'), ',');
        $maks  = $this->nilai_maks ? '/' . $this->nilai_maks : '';

        return mb_strtoupper((string) $this->predikat) . ' (' . $nilai . $maks . ')';
    }

    public static function tanggalIndonesia(Carbon $tanggal): string
    {
        return $tanggal->copy()->locale('id')->translatedFormat('j F Y');
    }
}

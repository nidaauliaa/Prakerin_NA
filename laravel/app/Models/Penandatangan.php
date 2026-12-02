<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** Orang yang menandatangani Surat Balasan Ijin Prakerin (nama, jabatan, dan gambar TTD-nya). */
class Penandatangan extends Model
{
    protected $table = 'penandatangan';

    protected $fillable = ['nama', 'jabatan', 'ttd_path', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function surat(): HasMany
    {
        return $this->hasMany(SuratBalasan::class, 'penandatangan_id');
    }

    public function punyaTtd(): bool
    {
        return filled($this->ttd_path) && Storage::disk('local')->exists($this->ttd_path);
    }

    /** Gambar TTD sebagai data URI (dipakai dompdf, tanpa perlu akses URL/chroot). */
    public function ttdDataUri(): ?string
    {
        if (! $this->punyaTtd()) {
            return null;
        }

        $path = Storage::disk('local')->path($this->ttd_path);
        $mime = strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }
}

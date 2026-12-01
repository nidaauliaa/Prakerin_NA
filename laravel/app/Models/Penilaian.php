<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends Model
{
    protected $table = 'penilaian';

    protected $fillable = [
        'form_penilaian_id', 'data_magang_id', 'nama_penilai', 'jabatan_penilai',
        'nilai_akhir', 'nilai_maks', 'predikat', 'catatan',
    ];

    protected $casts = ['nilai_akhir' => 'float'];

    public function form(): BelongsTo
    {
        return $this->belongsTo(FormPenilaian::class, 'form_penilaian_id');
    }

    public function dataMagang(): BelongsTo
    {
        return $this->belongsTo(DataMagang::class, 'data_magang_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(PenilaianNilai::class, 'penilaian_id');
    }
}

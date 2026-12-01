<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KriteriaPenilaian extends Model
{
    protected $table = 'form_penilaian_kriteria';

    protected $fillable = ['form_penilaian_id', 'nama', 'keterangan', 'tipe', 'wajib', 'urutan'];

    protected $casts = ['wajib' => 'boolean'];

    public function skala(): bool
    {
        return $this->tipe === 'skala';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GaleriMagang extends Model
{
    protected $table = 'galeri_magang';

    protected $fillable = ['path', 'keterangan', 'urutan'];

    public function url(): string
    {
        return PengaturanSitus::urlGambar($this->path);
    }

    /** Urutan tampil: angka urutan kecil dulu, lalu yang lebih lama. */
    public function scopeTerurut($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}

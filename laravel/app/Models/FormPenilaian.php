<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FormPenilaian extends Model
{
    protected $table = 'form_penilaian';

    protected $fillable = [
        'kode', 'judul', 'deskripsi', 'banner', 'bagian', 'skala_maks', 'label_min', 'label_maks',
        'aturan_predikat', 'departemen_id', 'status', 'dibuat_oleh',
    ];

    protected $casts = [
        'aturan_predikat' => 'array',
        'skala_maks'      => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $form) {
            $form->kode ??= Str::lower(Str::random(24));   // sulit ditebak, dipakai sebagai link
        });
    }

    public function kriteria(): HasMany
    {
        return $this->hasMany(KriteriaPenilaian::class, 'form_penilaian_id')->orderBy('urutan')->orderBy('id');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'form_penilaian_id');
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    /** Peserta yang dipilih admin untuk form ini. Kosong = semua peserta (disaring departemen bila diisi). */
    public function pesertaDipilih(): BelongsToMany
    {
        return $this->belongsToMany(DataMagang::class, 'form_penilaian_peserta', 'form_penilaian_id', 'data_magang_id');
    }

    public function dibuka(): bool
    {
        return $this->status === 'dibuka';
    }

    public function link(): string
    {
        return route('penilaian.isi', $this->kode);
    }

    public function bannerUrl(): ?string
    {
        return $this->banner ? route('penilaian.banner', ['kode' => $this->kode, 'v' => substr(md5($this->banner), 0, 8)]) : null;
    }

    /** Total tertinggi yang mungkin = jumlah pertanyaan skala x nilai skala tertinggi. */
    public function maksTotal(): int
    {
        return $this->kriteria->where('tipe', 'skala')->count() * (int) $this->skala_maks;
    }

    /** Aturan predikat (urut dari batas tertinggi); null di database = bawaan dari config. */
    public function aturan(): array
    {
        $aturan = $this->aturan_predikat ?: config('prakerin.penilaian.predikat', []);
        usort($aturan, fn ($a, $b) => (int) $b['min'] <=> (int) $a['min']);

        return $aturan;
    }

    /** @return array{label:string,kode:string} predikat untuk total skor tertentu */
    public function predikatUntuk(float $total): array
    {
        $aturan = $this->aturan();

        foreach ($aturan as $a) {
            if ($total >= (int) $a['min']) {
                return ['label' => $a['label'], 'kode' => $a['kode'] ?? ''];
            }
        }

        $terendah = end($aturan) ?: ['label' => '-', 'kode' => ''];

        return ['label' => $terendah['label'], 'kode' => $terendah['kode'] ?? ''];
    }

    /** Keterangan rentang tiap predikat, mis. "Cukup (C): 16 - 27". Dipakai di bagian bawah form. */
    public function legenda(): array
    {
        $aturan = $this->aturan();
        $maks   = $this->maksTotal();
        $hasil  = [];

        foreach ($aturan as $i => $a) {
            $min   = (int) $a['min'];
            $atas  = $i === 0 ? $maks : (int) $aturan[$i - 1]['min'] - 1;
            $rentang = match (true) {
                $i === 0                     => "≥ {$min}",
                $min === 0                   => "≤ {$atas}",
                default                      => "{$min} - {$atas}",
            };
            $hasil[] = ['label' => $a['label'], 'kode' => $a['kode'] ?? '', 'min' => $min, 'rentang' => $rentang];
        }

        return $hasil;
    }

    /** Peserta yang masih bisa dinilai lewat form ini (belum pernah dinilai di form ini). */
    public function pesertaBelumDinilai()
    {
        $dipilih = $this->pesertaDipilih()->pluck('data_magang.id');

        return DataMagang::query()
            ->when(
                $dipilih->isNotEmpty(),
                fn ($q) => $q->whereIn('id', $dipilih),
                fn ($q) => $q->when($this->departemen_id, fn ($q2, $id) => $q2->where('departemen_id', $id))
            )
            ->whereNotIn('id', $this->penilaian()->select('data_magang_id'))
            ->orderBy('nama');
    }
}

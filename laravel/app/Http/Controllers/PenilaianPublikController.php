<?php

namespace App\Http\Controllers;

use App\Models\FormPenilaian;
use App\Models\Penilaian;
use App\Services\SinkronSuratKeterangan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Halaman publik (tanpa login) yang dibuka penilai lewat link form penilaian. */
class PenilaianPublikController extends Controller
{
    public function tampil(string $kode)
    {
        $form = FormPenilaian::where('kode', $kode)->with('kriteria')->firstOrFail();

        return view('penilaian.isi', [
            'form'    => $form,
            'peserta' => $form->dibuka()
                ? $form->pesertaBelumDinilai()->get(['id', 'nama', 'asal_sekolah', 'jurusan'])
                : collect(),
        ]);
    }

    /** Gambar banner form (disajikan lewat rute supaya tidak bergantung pada storage:link / subfolder hosting). */
    public function banner(string $kode)
    {
        $form = FormPenilaian::where('kode', $kode)->firstOrFail();
        $disk = Storage::disk('public');

        abort_if(blank($form->banner) || ! $disk->exists($form->banner), 404);

        return response()->file($disk->path($form->banner), ['Cache-Control' => 'public, max-age=86400']);
    }

    public function kirim(Request $request, string $kode, SinkronSuratKeterangan $sinkron)
    {
        $form = FormPenilaian::where('kode', $kode)->with('kriteria')->firstOrFail();

        if (! $form->dibuka()) {
            return back()->withErrors(['form' => 'Form penilaian ini sudah ditutup.']);
        }

        $rules = [
            'data_magang_id'  => ['required', 'integer'],
            'nama_penilai'    => ['required', 'string', 'max:150'],
            'jabatan_penilai' => ['required', 'string', 'max:150'],
        ];
        $pesan = [
            'data_magang_id.required'  => 'Pilih peserta yang dinilai.',
            'nama_penilai.required'    => 'Nama penilai wajib diisi.',
            'jabatan_penilai.required' => 'Jabatan penilai wajib diisi.',
        ];

        $maks = (int) $form->skala_maks;
        foreach ($form->kriteria as $k) {
            $judul = '"' . mb_strimwidth($k->nama, 0, 60, '...') . '"';

            if ($k->skala()) {
                $rules["nilai.{$k->id}"]          = [$k->wajib ? 'required' : 'nullable', 'integer', "between:1,{$maks}"];
                $pesan["nilai.{$k->id}.required"] = "Pertanyaan {$judul} wajib dipilih.";
                $pesan["nilai.{$k->id}.integer"]  = "Jawaban {$judul} tidak valid.";
                $pesan["nilai.{$k->id}.between"]  = "Jawaban {$judul} harus antara 1 dan {$maks}.";
            } else {
                $rules["teks.{$k->id}"]          = [$k->wajib ? 'required' : 'nullable', 'string', 'max:1000'];
                $pesan["teks.{$k->id}.required"] = "Pertanyaan {$judul} wajib diisi.";
                $pesan["teks.{$k->id}.max"]      = "Jawaban {$judul} maksimal 1000 karakter.";
            }
        }

        $data = $request->validate($rules, $pesan);

        // Peserta harus masih ada di daftar form ini (sesuai departemen & belum dinilai).
        $peserta = $form->pesertaBelumDinilai()->whereKey($data['data_magang_id'])->first();
        if (! $peserta) {
            return back()->withInput()->withErrors(['data_magang_id' => 'Peserta tidak ditemukan atau sudah dinilai di form ini.']);
        }

        // Total skor = jumlah semua jawaban skala; predikat dari rentang total (aturan form).
        $total = (float) $form->kriteria->filter->skala()->sum(fn ($k) => (int) ($data['nilai'][$k->id] ?? 0));
        $nilaiMaks = $form->maksTotal();

        try {
            DB::transaction(function () use ($form, $peserta, $data, $total, $nilaiMaks) {
                $penilaian = Penilaian::create([
                    'form_penilaian_id' => $form->id,
                    'data_magang_id'    => $peserta->id,
                    'nama_penilai'      => $data['nama_penilai'],
                    'jabatan_penilai'   => $data['jabatan_penilai'],
                    'nilai_akhir'       => $total,
                    'nilai_maks'        => $nilaiMaks,
                    'predikat'          => $form->predikatUntuk($total)['label'],
                ]);

                foreach ($form->kriteria as $k) {
                    $penilaian->nilai()->create([
                        'kriteria_id'   => $k->id,
                        'nama_kriteria' => $k->nama,
                        'nilai'         => $k->skala() && isset($data['nilai'][$k->id]) ? (int) $data['nilai'][$k->id] : null,
                        'jawaban_teks'  => $k->skala() ? null : ($data['teks'][$k->id] ?? null),
                    ]);
                }
            });
        } catch (QueryException $e) {
            // Dua penilai mengirim untuk peserta yang sama hampir bersamaan (unique form + peserta).
            return back()->withInput()->withErrors(['data_magang_id' => 'Peserta ini baru saja dinilai di form yang sama.']);
        }

        // Nilai langsung masuk ke Surat Keterangan peserta (draft sampai diterbitkan HRD).
        $sinkron->jalankan($peserta);

        return redirect()->route('penilaian.isi', $kode)
            ->with('terkirim', $peserta->nama)
            ->with('skor', ['total' => $total, 'maks' => $nilaiMaks, 'predikat' => $form->predikatUntuk($total)['label']]);
    }
}

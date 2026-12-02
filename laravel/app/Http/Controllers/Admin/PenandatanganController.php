<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Penandatangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Daftar penandatangan Surat Balasan: nama, jabatan, dan gambar TTD masing-masing. */
class PenandatanganController extends Controller
{
    public function index()
    {
        return view('admin.penandatangan.index', [
            'daftar' => Penandatangan::withCount('surat')->orderByDesc('aktif')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $p = Penandatangan::create([
            'nama'    => $data['nama'],
            'jabatan' => $data['jabatan'],
            'aktif'   => true,
        ]);

        if ($request->hasFile('ttd')) {
            $p->update(['ttd_path' => $request->file('ttd')->store('penandatangan', 'local')]);
        }

        return redirect()->route('admin.penandatangan.index')->with('sukses', "Penandatangan {$p->nama} ditambahkan.");
    }

    public function update(Request $request, Penandatangan $penandatangan)
    {
        $data = $this->validasi($request);

        $penandatangan->fill([
            'nama'    => $data['nama'],
            'jabatan' => $data['jabatan'],
            'aktif'   => $request->boolean('aktif'),
        ]);

        if ($request->hasFile('ttd') || $request->boolean('hapus_ttd')) {
            if ($penandatangan->ttd_path) {
                Storage::disk('local')->delete($penandatangan->ttd_path);
            }
            $penandatangan->ttd_path = $request->hasFile('ttd')
                ? $request->file('ttd')->store('penandatangan', 'local')
                : null;
        }

        $penandatangan->save();

        return redirect()->route('admin.penandatangan.index')->with('sukses', "Data {$penandatangan->nama} diperbarui.");
    }

    public function destroy(Penandatangan $penandatangan)
    {
        if ($penandatangan->surat()->exists()) {
            return back()->withErrors(['hapus' => "{$penandatangan->nama} sudah dipakai di surat balasan. Nonaktifkan saja, jangan dihapus."]);
        }

        if ($penandatangan->ttd_path) {
            Storage::disk('local')->delete($penandatangan->ttd_path);
        }
        $penandatangan->delete();

        return redirect()->route('admin.penandatangan.index')->with('sukses', 'Penandatangan dihapus.');
    }

    /** Pratinjau gambar TTD (disk privat) untuk halaman admin. */
    public function ttd(Penandatangan $penandatangan)
    {
        abort_unless($penandatangan->punyaTtd(), 404);

        return response()->file(Storage::disk('local')->path($penandatangan->ttd_path));
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama'    => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:150'],
            'ttd'     => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
        ], [
            'nama.required'    => 'Nama penandatangan wajib diisi.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'ttd.image'        => 'Gambar TTD harus berupa gambar (PNG/JPG).',
            'ttd.mimes'        => 'Gambar TTD harus berformat PNG atau JPG.',
            'ttd.max'          => 'Ukuran gambar TTD maksimal 1 MB.',
            'ttd.uploaded'     => 'Gambar TTD gagal diunggah (ukuran maksimal 1 MB).',
        ]);
    }
}

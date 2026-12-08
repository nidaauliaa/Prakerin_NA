<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Models\Lamaran;
use App\Models\SuratKeterangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

/** Dashboard peserta: profil, riwayat lamaran, notifikasi, dan unduh surat balasan. */
class DashboardController extends Controller
{
    private const BERKAS = [
        'foto'  => 'foto_pas',
        'cv'    => 'cv_path',
        'surat' => 'surat_permohonan_path',
    ];

    public function index()
    {
        $pelamar = Auth::guard('pelamar')->user();

        $riwayat = $pelamar->lamaran()
            ->with(['lowongan' => fn ($q) => $q->withTrashed(), 'divisi', 'suratBalasan', 'dataMagang.suratKeterangan'])
            ->latest('id')
            ->get();

        $diterima = $riwayat->where('status', 'diterima')->values();

        return view('pelamar.dashboard', [
            'pelamar'  => $pelamar,
            'riwayat'  => $riwayat,
            'profil'   => $pelamar->profil(),                                  // data diri (diisi sekali, dipakai semua lamaran)
            'lengkap'  => $pelamar->profilLengkap(),
            'diterima' => $diterima,                                           // bahan notifikasi
            'ada'      => [                                                    // berkas mana yang pernah diunggah
                'cv'    => filled($pelamar->cv_path) || $riwayat->contains(fn ($l) => (bool) $l->cv_path),
                'surat' => filled($pelamar->surat_permohonan_path) || $riwayat->contains(fn ($l) => (bool) $l->surat_permohonan_path),
                'foto'  => (bool) $pelamar->fotoPath(),
            ],
            'sisa'     => max(0, \App\Models\Pelamar::MAKS_LAMARAN - $riwayat->count()),
            // Tab "Surat Keterangan": lamaran diterima beserta surat keterangan (bila sudah dibuat HRD)
            'keterangan' => $diterima,
            'keteranganTerbit' => $diterima->filter(fn ($l) => $l->dataMagang?->suratKeterangan?->tayang())->count(),
            'cfgKeterangan' => config('prakerin.surat_keterangan'),
        ]);
    }

    /** Berkas milik pelamar sendiri (disimpan di disk privat), diambil dari lamaran terbaru yang memilikinya. */
    public function berkas(string $jenis)
    {
        $kolom = self::BERKAS[$jenis] ?? abort(404);

        $pelamar = Auth::guard('pelamar')->user();
        $path    = $pelamar->{$kolom} ?: $pelamar->lamaran()->whereNotNull($kolom)->latest('id')->value($kolom);

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    /** Foto profil untuk header & dashboard. */
    public function foto()
    {
        $path = Auth::guard('pelamar')->user()->fotoPath();

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    /** Menu foto di header -> "Ubah Foto Profil". */
    public function ubahFoto(Request $request)
    {
        $v = Validator::make($request->all(), [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image'    => 'Berkas harus berupa gambar (JPG/PNG).',
            'foto.mimes'    => 'Format foto harus JPG atau PNG.',
            'foto.max'      => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah (ukuran maksimal 2 MB).',
        ]);

        if ($v->fails()) {
            return back()->with('galat_foto', $v->errors()->first());
        }

        $pelamar = Auth::guard('pelamar')->user();
        $lama    = $pelamar->foto_profil;

        $pelamar->update(['foto_profil' => $request->file('foto')->store('pelamar/foto', 'local')]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('sukses_foto', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Unduh Surat Balasan Ijin Prakerin -- hanya milik sendiri, sudah diterima, dan HRD sudah mengunggah
     * berkas yang ditandatangani basah + cap. (PDF buatan sistem hanya untuk HRD, bukan untuk pelamar.)
     */
    public function suratBalasan(Lamaran $lamaran)
    {
        abort_unless((int) $lamaran->pelamar_id === (int) Auth::guard('pelamar')->id(), 404);

        $surat = $lamaran->suratBalasan;
        abort_unless($lamaran->status === 'diterima' && $surat?->sudahDiunggah(), 404);
        abort_unless(Storage::disk('local')->exists($surat->file_ttd_path), 404);

        $nama = 'Surat-Balasan-Prakerin-' . (Str::slug($lamaran->nama) ?: 'peserta') . '.pdf';

        return response()->download(Storage::disk('local')->path($surat->file_ttd_path), $nama, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Surat Keterangan selesai prakerin -- hanya milik sendiri, sudah diterbitkan, dan berkas yang SUDAH
     * ditandatangani basah sudah diunggah HRD. Tanpa parameter tampil di halaman (pratinjau), ?unduh=1 untuk diunduh.
     */
    public function suratKeterangan(Request $request, SuratKeterangan $surat)
    {
        $milikSendiri = Lamaran::where('pelamar_id', Auth::guard('pelamar')->id())
            ->where('data_magang_id', $surat->data_magang_id)
            ->exists();

        abort_unless($milikSendiri && $surat->tayang(), 404);
        abort_unless(Storage::disk('local')->exists($surat->file_ttd_path), 404);

        $surat->loadMissing('dataMagang');
        $nama   = 'Surat-Keterangan-Prakerin-' . (Str::slug($surat->dataMagang->nama) ?: 'peserta') . '.pdf';
        $header = ['Content-Type' => 'application/pdf'];

        if ($request->boolean('unduh')) {
            return response()->download(Storage::disk('local')->path($surat->file_ttd_path), $nama, $header);
        }

        return response()->file(Storage::disk('local')->path($surat->file_ttd_path), $header + ['Content-Disposition' => 'inline; filename="' . $nama . '"']);
    }
}

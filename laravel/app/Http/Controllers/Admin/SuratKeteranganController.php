<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuratKeterangan;
use App\Services\SinkronSuratKeterangan;
use App\Services\SuratKeteranganPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Alur Surat Keterangan selesai prakerin:
 *  1. Nilai terisi otomatis dari form penilaian (SinkronSuratKeterangan); HRD melengkapi nomor, tanggal, penempatan (simpan).
 *  2. HRD mengunduh PDF-nya (pdf?unduh=1), mencetak, lalu menandatangani basah.
 *  3. HRD memindai dan mengunggah hasilnya (unggah).
 *  4. HRD menerbitkan (terbitkan) -> hanya berkas bertanda tangan itu yang tampil di Dashboard Peserta.
 */
class SuratKeteranganController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->status, ['draft', 'terbit'], true) ? $request->status : 'semua';

        $surat = SuratKeterangan::with('dataMagang.departemen')
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.surat-keterangan.index', [
            'surat'  => $surat,
            'status' => $status,
            'hitung' => [
                'draft' => SuratKeterangan::where('status', 'draft')->count(),
                'terbit' => SuratKeterangan::where('status', 'terbit')->count(),
            ],
            'rows'   => $surat->getCollection()->map(fn (SuratKeterangan $s) => [
                'id'            => $s->id,
                'nama'          => $s->dataMagang->nama,
                'nomor_surat'   => $s->nomor_surat ?? '',
                'tanggal_surat' => ($s->tanggal_surat ?? today())->toDateString(),
                'penempatan'    => $s->penempatan ?? '',
                'tgl_mulai'     => $s->tgl_mulai?->toDateString() ?? '',
                'tgl_selesai'   => $s->tgl_selesai?->toDateString() ?? '',
                'url'           => route('admin.surat-keterangan.simpan', $s),
                'url_unggah'    => route('admin.surat-keterangan.unggah', $s),
                'ada_berkas'    => $s->sudahDiunggah(),
            ])->values(),
        ]);
    }

    public function simpan(Request $request, SuratKeterangan $surat)
    {
        $data = $request->validate([
            'nomor_surat'   => ['required', 'string', 'max:30'],
            'tanggal_surat' => ['required', 'date'],
            'penempatan'    => ['required', 'string', 'max:150'],
            'tgl_mulai'     => ['required', 'date'],
            'tgl_selesai'   => ['required', 'date', 'after_or_equal:tgl_mulai'],
        ], [
            'nomor_surat.required'       => 'Nomor surat wajib diisi.',
            'tanggal_surat.required'     => 'Tanggal surat wajib diisi.',
            'penempatan.required'        => 'Penempatan wajib diisi.',
            'tgl_mulai.required'         => 'Tanggal mulai wajib diisi.',
            'tgl_selesai.required'       => 'Tanggal selesai wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $surat->update($data);

        $pesan = "Data surat {$surat->dataMagang->nama} disimpan.";
        if ($surat->sudahDiunggah()) {
            $pesan .= ' Catatan: berkas bertanda tangan yang sudah diunggah TIDAK ikut berubah. Unduh PDF baru, tanda tangani, lalu unggah ulang bila isi surat berubah.';
        }

        return back()->with('sukses', $pesan);
    }

    /** Ambil ulang nilai dari penilaian terbaru (berguna untuk surat yang sudah terbit). */
    public function sinkron(SuratKeterangan $surat, SinkronSuratKeterangan $sinkron)
    {
        $sinkron->jalankan($surat->dataMagang, paksa: true);

        $pesan = "Nilai surat {$surat->dataMagang->nama} diperbarui dari data penilaian.";
        if ($surat->sudahDiunggah()) {
            $pesan .= ' Catatan: berkas bertanda tangan yang sudah diunggah TIDAK ikut berubah; unggah ulang bila nilainya berubah.';
        }

        return back()->with('sukses', $pesan);
    }

    public function terbitkan(SuratKeterangan $surat)
    {
        if (! $surat->lengkap()) {
            return back()->withErrors(['surat' => 'Lengkapi nomor, tanggal, penempatan, dan periode surat lebih dulu (tombol Edit).']);
        }

        if (! $surat->sudahDiunggah()) {
            return back()->withErrors(['surat' => 'Unggah dulu berkas surat yang sudah ditandatangani (hasil scan PDF) sebelum menerbitkan.']);
        }

        $surat->update([
            'status'           => 'terbit',
            'diterbitkan_pada' => now(),
            'diterbitkan_oleh' => config('auth.guards.admin') ? Auth::guard('admin')->id() : null,
        ]);

        return back()->with('sukses', "Surat keterangan {$surat->dataMagang->nama} diterbitkan. Peserta kini bisa melihat & mengunduh surat bertanda tangan itu dari Dashboard Peserta.");
    }

    public function tarik(SuratKeterangan $surat)
    {
        $surat->update(['status' => 'draft', 'diterbitkan_pada' => null, 'diterbitkan_oleh' => null]);

        return back()->with('sukses', "Surat {$surat->dataMagang->nama} ditarik kembali menjadi draft.");
    }

    /** PDF buatan sistem untuk HRD: pratinjau di tab baru, atau ?unduh=1 untuk diunduh (dicetak & ditandatangani). */
    public function pdf(Request $request, SuratKeterangan $surat)
    {
        if (! $surat->lengkap()) {
            return back()->withErrors(['surat' => 'Pratinjau PDF baru bisa dibuka setelah nomor, tanggal, penempatan, dan periode surat diisi.']);
        }

        return SuratKeteranganPdf::respons($surat, inline: ! $request->boolean('unduh'));
    }

    /** HRD mengunggah surat yang sudah ditandatangani basah (hasil scan, PDF). */
    public function unggah(Request $request, SuratKeterangan $surat)
    {
        $request->validate([
            'file_surat' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ], [
            'file_surat.required'  => 'Pilih berkas PDF surat yang sudah ditandatangani.',
            'file_surat.mimes'     => 'Berkas harus berformat PDF.',
            'file_surat.mimetypes' => 'Berkas harus berformat PDF.',
            'file_surat.max'       => 'Ukuran berkas maksimal 5 MB.',
            'file_surat.uploaded'  => 'Berkas gagal diunggah (ukuran maksimal 5 MB).',
        ]);

        $berkas = $request->file('file_surat');
        $lama   = $surat->file_ttd_path;

        $surat->update([
            'file_ttd_path'          => $berkas->store('surat-keterangan', 'local'),
            'file_ttd_nama'          => mb_substr($berkas->getClientOriginalName(), 0, 250),
            'file_ttd_diunggah_pada' => now(),
            'file_ttd_diunggah_oleh' => config('auth.guards.admin') ? Auth::guard('admin')->id() : null,
        ]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        $nama  = $surat->dataMagang->nama;
        $pesan = $surat->terbit()
            ? "Berkas bertanda tangan {$nama} diganti. Peserta langsung melihat berkas yang baru."
            : "Berkas bertanda tangan {$nama} berhasil diunggah. Klik Terbitkan agar tampil di Dashboard Peserta.";

        return back()->with('sukses', $pesan);
    }

    /** Lihat berkas bertanda tangan yang sudah diunggah (untuk admin). */
    public function berkas(SuratKeterangan $surat)
    {
        abort_unless($surat->sudahDiunggah() && Storage::disk('local')->exists($surat->file_ttd_path), 404);

        return response()->file(Storage::disk('local')->path($surat->file_ttd_path), ['Content-Type' => 'application/pdf']);
    }

    /** Hapus berkas yang salah unggah. Surat otomatis kembali draft supaya tidak tampil di peserta. */
    public function hapusUnggahan(SuratKeterangan $surat)
    {
        if ($surat->file_ttd_path) {
            Storage::disk('local')->delete($surat->file_ttd_path);
        }

        $surat->update([
            'file_ttd_path' => null, 'file_ttd_nama' => null,
            'file_ttd_diunggah_pada' => null, 'file_ttd_diunggah_oleh' => null,
            'status' => 'draft', 'diterbitkan_pada' => null, 'diterbitkan_oleh' => null,
        ]);

        return back()->with('sukses', "Berkas bertanda tangan {$surat->dataMagang->nama} dihapus dan surat kembali menjadi draft. Unggah berkas yang benar lalu terbitkan lagi.");
    }
}

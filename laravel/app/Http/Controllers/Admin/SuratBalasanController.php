<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lamaran;
use App\Models\Penandatangan;
use App\Models\SuratBalasan;
use App\Services\SuratBalasanPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Alur Surat Balasan Ijin Prakerin:
 *  1. Lamaran diterima -> HRD mengisi data surat (simpan).
 *  2. HRD mengunduh PDF-nya (pdf?unduh=1), mencetak, tanda tangan basah + cap.
 *  3. HRD memindai lalu mengunggah hasilnya (unggah) -> baru bisa diunduh pelamar dari Dashboard Peserta.
 */
class SuratBalasanController extends Controller
{
    public function simpan(Request $request, Lamaran $lamaran)
    {
        if ($lamaran->status !== 'diterima') {
            return back()->withErrors(['surat' => 'Surat balasan hanya bisa dibuat untuk lamaran yang sudah diterima.']);
        }

        $data = $request->validate([
            'nomor_surat'      => ['required', 'string', 'max:30'],
            'tanggal_surat'    => ['required', 'date'],
            'ditujukan_kepada' => ['required', 'string', 'max:150'],
            'tgl_pengajuan'    => ['required', 'date'],
            'media_pengajuan'  => ['required', 'in:Website Prakerin,Pengajuan Sekolah'],
            'tgl_mulai'        => ['required', 'date'],
            'tgl_selesai'      => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'tgl_induction'    => ['required', 'date'],
            'jam_induction'    => ['required', 'regex:/^([01]?\d|2[0-3])[.:][0-5]\d$/'],
            'penandatangan_id' => ['required', 'integer', 'exists:penandatangan,id'],
            'cetak_ttd'        => ['nullable', 'boolean'],
        ], [
            'nomor_surat.required'      => 'Nomor surat wajib diisi.',
            'tanggal_surat.required'    => 'Tanggal surat wajib diisi.',
            'ditujukan_kepada.required' => 'Kolom "Ditujukan kepada" wajib diisi.',
            'tgl_pengajuan.required'    => 'Tanggal pengajuan wajib diisi.',
            'media_pengajuan.required'  => 'Media pengajuan wajib dipilih.',
            'media_pengajuan.in'        => 'Media pengajuan harus Website Prakerin atau Pengajuan Sekolah.',
            'tgl_mulai.required'        => 'Tanggal mulai pelaksanaan wajib diisi.',
            'tgl_selesai.required'      => 'Tanggal selesai pelaksanaan wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'tgl_induction.required'    => 'Tanggal induction wajib diisi.',
            'jam_induction.required'    => 'Jam induction wajib diisi.',
            'jam_induction.regex'       => 'Jam induction harus berformat jam.menit, mis. 09.00.',
            'penandatangan_id.required' => 'Penandatangan wajib dipilih.',
            'penandatangan_id.exists'   => 'Penandatangan yang dipilih tidak valid.',
        ]);

        $data['jam_induction'] = SuratBalasan::normalisasiJam($data['jam_induction']);
        $data['cetak_ttd']     = $request->boolean('cetak_ttd');

        if ($data['cetak_ttd'] && ! Penandatangan::find($data['penandatangan_id'])?->punyaTtd()) {
            return back()->withInput()->withErrors([
                'cetak_ttd' => 'Penandatangan ini belum punya gambar TTD. Unggah dulu di menu Penandatangan Surat, atau hilangkan centang "cetak gambar TTD".',
            ]);
        }

        $lama = $lamaran->suratBalasan;
        $baru = ! $lama;

        SuratBalasan::updateOrCreate(
            ['lamaran_id' => $lamaran->id],
            $data + ['dibuat_oleh' => $this->adminId()]
        );

        $pesan = $baru
            ? "Data surat balasan untuk {$lamaran->nama} disimpan. Unduh PDF-nya untuk ditandatangani + cap basah, lalu unggah hasil scan-nya."
            : "Surat balasan untuk {$lamaran->nama} diperbarui.";

        if ($lama?->sudahDiunggah()) {
            $pesan .= ' Catatan: berkas bertanda tangan yang sudah diunggah sebelumnya TIDAK ikut berubah. Unggah ulang bila isi surat berubah.';
        }

        return $this->kembali($lamaran)->with('sukses', $pesan);
    }

    /** PDF untuk HRD: pratinjau di tab baru, atau ?unduh=1 untuk diunduh (dicetak & ditandatangani). */
    public function pdf(Request $request, Lamaran $lamaran)
    {
        $surat = $lamaran->suratBalasan;
        abort_unless($surat, 404);

        return SuratBalasanPdf::respons($surat, inline: ! $request->boolean('unduh'));
    }

    /** HRD mengunggah surat yang sudah ditandatangani basah + cap (hasil scan, PDF). */
    public function unggah(Request $request, Lamaran $lamaran)
    {
        $surat = $lamaran->suratBalasan;

        if ($lamaran->status !== 'diterima' || ! $surat) {
            return back()->withErrors(['surat' => 'Isi dan simpan data surat balasan terlebih dahulu sebelum mengunggah berkas.']);
        }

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
            'file_ttd_path'          => $berkas->store('surat-balasan', 'local'),
            'file_ttd_nama'          => mb_substr($berkas->getClientOriginalName(), 0, 250),
            'file_ttd_diunggah_pada' => now(),
            'file_ttd_diunggah_oleh' => $this->adminId(),
        ]);

        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return $this->kembali($lamaran)->with('sukses', "Surat balasan bertanda tangan untuk {$lamaran->nama} berhasil diunggah. Pelamar kini bisa mengunduhnya dari Dashboard Peserta.");
    }

    /** Lihat berkas yang sudah diunggah (untuk admin). */
    public function berkas(Lamaran $lamaran)
    {
        $path = $lamaran->suratBalasan?->file_ttd_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Content-Type' => 'application/pdf']);
    }

    /** Tarik kembali berkas yang salah unggah: pelamar kembali melihat "akan segera diupload". */
    public function hapusUnggahan(Lamaran $lamaran)
    {
        $surat = $lamaran->suratBalasan;
        abort_unless($surat, 404);

        if ($surat->file_ttd_path) {
            Storage::disk('local')->delete($surat->file_ttd_path);
        }

        $surat->update([
            'file_ttd_path' => null, 'file_ttd_nama' => null,
            'file_ttd_diunggah_pada' => null, 'file_ttd_diunggah_oleh' => null,
        ]);

        return $this->kembali($lamaran)->with('sukses', 'Berkas surat bertanda tangan dihapus. Unggah berkas yang benar agar pelamar bisa mengunduhnya.');
    }

    private function kembali(Lamaran $lamaran)
    {
        return redirect()->route('admin.lamaran.index', ['status' => 'diterima', 'buka' => $lamaran->id]);
    }

    private function adminId(): ?int
    {
        return config('auth.guards.admin') ? Auth::guard('admin')->id() : null;
    }
}

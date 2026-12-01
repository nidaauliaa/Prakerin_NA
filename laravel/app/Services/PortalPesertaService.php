<?php

namespace App\Services;

use App\Models\Lamaran;
use App\Models\Pelamar;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyambungkan akun PRESENSI (users + data_magang) ke akun PORTAL PRAKERIN (pelamar + lamaran).
 *
 * Peserta yang masuk lewat impor Excel / penautan lama hanya punya akun presensi, jadi tidak punya akun portal
 * dan tidak bisa membuka Dashboard Peserta (riwayat, Surat Keterangan). Service ini membuatkan akun portal
 * beserta lamaran jalur "internal" berstatus diterima yang menunjuk ke data_magang miliknya.
 * Dashboard Peserta lalu bekerja persis seperti peserta jalur portal biasa.
 *
 * Aman dipanggil berulang: bila sudah tersambung, akun yang ada dipakai lagi.
 * Akun portal yang sudah ada TIDAK dicocokkan lewat email/NIS-NIM (keduanya diisi sendiri oleh pendaftar dan tidak
 * diverifikasi), supaya orang lain tidak bisa "mengambil alih" sambungan ini. Penyambungan hanya lewat lamaran yang
 * memang menunjuk ke data_magang peserta tersebut.
 */
class PortalPesertaService
{
    public function untukUser(User $user): ?Pelamar
    {
        $dm = $user->dataMagang;

        if (! $dm) {
            return null;   // mentor / admin / akun tanpa data magang
        }

        $privat = null;

        try {
            return DB::transaction(function () use ($user, $dm, &$privat) {
                // Sudah tersambung (jalur portal, jalur internal, atau pernah disambungkan di sini)?
                $lamaran = Lamaran::where('data_magang_id', $dm->id)
                    ->whereNotNull('pelamar_id')
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if ($lamaran && ($pelamar = Pelamar::find($lamaran->pelamar_id))) {
                    return $pelamar;
                }

                $email = $this->emailPortal($user);

                $privat  = $this->salinFoto($dm->foto_pas);
                $pelamar = Pelamar::create([
                    'nama'                 => $dm->nama ?: $user->name,
                    'email'                => $email,
                    // Satu sandi untuk presensi & portal: pakai hash sandi akun presensi apa adanya.
                    'password'             => $user->getRawOriginal('password'),
                    'wajib_ganti_password' => false,   // sandi presensi sudah pasti diganti (halaman presensi mewajibkannya)
                    'tipe_magang'          => $dm->tipe_magang,
                    'jenis_kelamin'        => $dm->jenis_kelamin,
                    'nis_nim'              => $dm->nis_nim ?: $user->nis_nim,
                    'no_wa'                => $dm->no_wa,
                    'alamat'               => $dm->alamat,
                    'asal_sekolah'         => $dm->asal_sekolah ?: $user->asal_sekolah,
                    'jurusan'              => $dm->jurusan ?: $user->jurusan,
                    'pembimbing'           => $dm->pembimbing,
                    'no_wa_pembimbing'     => $dm->no_wa_pembimbing,
                    'foto_pas'             => $privat,
                ]);

                $mulai   = $this->tanggal($dm->tgl_mulai) ?? today();
                $selesai = $this->tanggal($dm->tgl_selesai) ?? $mulai->copy();

                Lamaran::create([
                    'jalur'            => 'internal',
                    'lowongan_id'      => null,
                    'divisi_id'        => null,   // posisi tampil dari data_magang.divisi
                    'pelamar_id'       => $pelamar->id,
                    'tipe_magang'      => $dm->tipe_magang ?: 'smk',
                    'nama'             => $pelamar->nama,
                    'jenis_kelamin'    => $dm->jenis_kelamin,
                    'email'            => $email,
                    'no_wa'            => $dm->no_wa,
                    'alamat'           => $dm->alamat,
                    'foto_pas'         => $privat,
                    'asal_sekolah'     => $pelamar->asal_sekolah,
                    'jurusan'          => $pelamar->jurusan,
                    'pembimbing'       => $dm->pembimbing,
                    'no_wa_pembimbing' => $dm->no_wa_pembimbing,
                    'nis_nim'          => $pelamar->nis_nim,
                    'tgl_mulai'        => $mulai,
                    'tgl_selesai'      => $selesai,
                    'status'           => 'diterima',
                    'diputuskan_pada'  => now(),
                    'catatan_admin'    => 'Disambungkan otomatis dari akun presensi.',
                    'data_magang_id'   => $dm->id,
                ]);

                return $pelamar;
            });
        } catch (\Throwable $e) {
            if ($privat) {
                Storage::disk('local')->delete($privat);   // jangan tinggalkan berkas yatim
            }
            throw $e;
        }
    }

    /** Email akun presensi bila ada & belum dipakai akun portal lain; kalau tidak, alamat internal yang pasti unik. */
    private function emailPortal(User $user): string
    {
        $email = mb_strtolower(trim((string) $user->email));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && ! Pelamar::where('email', $email)->exists()) {
            return $email;
        }

        return "peserta-{$user->id}@presensi.local";
    }

    private function tanggal($nilai): ?Carbon
    {
        return $nilai ? Carbon::parse($nilai) : null;
    }

    /** data_magang menyimpan foto di disk public; akun portal memakai disk privat. */
    private function salinFoto(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $baru = 'pelamar/foto/' . Str::uuid() . '.' . pathinfo($path, PATHINFO_EXTENSION);
        Storage::disk('local')->writeStream($baru, Storage::disk('public')->readStream($path));

        return $baru;
    }
}

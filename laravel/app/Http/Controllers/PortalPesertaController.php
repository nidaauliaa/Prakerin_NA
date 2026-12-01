<?php

namespace App\Http\Controllers;

use App\Services\PortalPesertaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tombol "Portal Prakerin" di halaman presensi: peserta yang sudah login presensi langsung masuk ke
 * Dashboard Peserta (lowongan, riwayat, Surat Keterangan) tanpa membuat akun / login lagi.
 */
class PortalPesertaController extends Controller
{
    public function masuk(Request $request, PortalPesertaService $layanan)
    {
        $user    = Auth::guard('web')->user();
        $pelamar = $layanan->untukUser($user);

        if (! $pelamar) {
            return redirect()->route('presensi.index')
                ->with('info', 'Akun ini belum terdaftar sebagai peserta magang, jadi belum bisa membuka Portal Prakerin. Hubungi HRD.');
        }

        Auth::guard('pelamar')->login($pelamar);
        $request->session()->regenerate();

        $tujuan = route('pelamar.dashboard');

        return redirect()->to($request->query('tujuan') === 'surat' ? $tujuan . '#surat-keterangan' : $tujuan);
    }
}

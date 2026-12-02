<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Balasan Ijin Pengajuan Prakerin - {{ $lamaran->nama }}</title>
{{--
    Mengikuti dokumen Word "SURAT BALASAN IJIN PRAKERIN":
    A4 | margin kiri-kanan 3,175 cm (1800 twip), atas-bawah 2,54 cm (1440 twip) | Verdana 10 pt, spasi tunggal.
    Verdana tidak ada di dompdf -> DejaVu Sans (lebar & tinggi barisnya hampir sama).
    Jarak antar bagian = kelipatan satu baris (11,64 pt), sama seperti baris kosong di Word.
    Tanpa kop surat; tanggal di sisi kanan.
--}}
<style>
    @page { margin: 72pt 90pt 72pt 90pt; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; line-height: 11.64pt; color: #000; }
    .p  { margin: 0; padding: 0; text-align: justify; }
    .kiri   { text-align: left; }
    .kanan  { text-align: right; }
    .tengah { text-align: center; }
    .b1 { padding-top: 11.64pt; }   /* satu baris kosong */
    .b2 { padding-top: 23.28pt; }   /* dua baris kosong */

    table.meta { border-collapse: collapse; }
    table.meta td { padding: 0; vertical-align: top; font-size: 10pt; line-height: 11.64pt; }

    table.peserta { border-collapse: collapse; width: 416.7pt; margin-left: 1.9pt; table-layout: fixed; }
    table.peserta th, table.peserta td { border: 0.25pt solid #000; padding: 0 5pt; text-align: center; vertical-align: middle; font-size: 10pt; line-height: 11.64pt; }
    table.peserta th { background: #bebebe; height: 12.8pt; font-weight: bold; }
    table.peserta td { height: 21.1pt; }
</style>
</head>
<body>

{{-- Tanggal surat: di kanan --}}
<div class="p kanan" style="padding-top: 19.8pt;">{{ $kota }}, {{ $tanggal($surat->tanggal_surat) }}</div>

{{-- No. dan Hal --}}
<div style="padding-top: 17.96pt;">
    <table class="meta">
        <tr><td style="width: 36pt;">No.</td><td>: {{ $surat->nomorLengkap() }}</td></tr>
        <tr><td style="width: 36pt;">Hal</td><td>: Balasan Ijin Pengajuan Prakerin</td></tr>
    </table>
</div>

<div class="p kiri b1">Kepada Yth,</div>
<div class="p kiri">Bapak/Ibu {{ $surat->ditujukan_kepada }}</div>
<div class="p kiri">Di tempat</div>

<div class="p kiri b1">Dengan hormat,</div>

<div class="p">Berdasarkan pengajuan Permohonan Kerja Praktek Industri dari {{ $lamaran->asal_sekolah }} pada tanggal {{ $tanggal($surat->tgl_pengajuan) }} melalui Surat {{ $surat->media_pengajuan }} Ke PT. Mekar Armada Jaya, maka dapat kami sampaikan bahwa Peserta berikut atas nama:</div>

{{-- Tabel peserta --}}
<div style="padding-top: 8.7pt;">
    <table class="peserta">
        <tr>
            <th style="width: 166.8pt;"><u>NAMA</u></th>
            <th style="width: 107.1pt;"><u>NPM/NIS</u></th>
            <th style="width: 142.8pt;">PROGRAM STUDI</th>
        </tr>
        <tr>
            <td><u>{{ $lamaran->nama }}</u></td>
            <td><u>{{ $lamaran->nis_nim ?: '-' }}</u></td>
            <td>{{ $lamaran->jurusan }}</td>
        </tr>
    </table>
</div>

<div class="p" style="padding-top: 13.3pt;"><b><u>DAPAT DITERIMA</u></b> di <b><u>PT MEKAR ARMADA JAYA</u></b> Magelang. Adapun pelaksanaan dimulai</div>

<div class="p tengah b1"><b><u>{{ $tanggal($surat->tgl_mulai) }} s/d {{ $tanggal($surat->tgl_selesai) }}</u></b></div>

<div class="p b1"><span>Kepada peserta yang bersangkutan di atas, dimohon menyerahkan </span><b>Foto berwarna ukuran 2 x 3 (2 lembar), FC kartu Mahasiswa/Pelajar yang masih berlaku (2 lembar), FC BPJS Ketenagakerjaan (2 lembar), FC KTP/KK (2 lembar).</b> Peserta Prakerin wajib datang sesuai waktu yang telah ditentukan yaitu <b><u>{{ $tanggal($surat->tgl_induction) }} pukul {{ $surat->jam_induction ?: '09.00' }} WIB</u></b> tepat, sesuai tanggal masuk untuk melakukan Training introduction.</div>

<div class="p b1">Demikian kami sampaikan agar menjadi perhatian, Terima kasih.</div>

{{-- Tanda tangan: 4 baris kosong untuk TTD basah + cap (atau gambar TTD bila dicentang) --}}
<div style="page-break-inside: avoid;">
    <div class="p kiri b2">Hormat Kami,</div>
    <div style="height: 46.56pt;">
        @if (! empty($ttdUri))
            <img src="{{ $ttdUri }}" alt="" style="display: block; height: 46pt; width: auto;">
        @endif
    </div>
    <div class="p kiri"><b><u>{{ $penandatangan['nama'] }}</u></b></div>
    <div class="p kiri"><b>{{ $penandatangan['jabatan'] }}</b></div>
</div>

</body>
</html>

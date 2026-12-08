<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Keterangan Prakerin - {{ $surat->dataMagang->nama }}</title>
<style>
    @php $mg = ($cfg['margin_inci'] ?? []) + ['atas' => 1, 'bawah' => 1, 'kiri' => 1.25, 'kanan' => 1.25]; @endphp
    @page { margin: {{ (float) $mg['atas'] }}in {{ (float) $mg['kanan'] }}in {{ (float) $mg['bawah'] }}in {{ (float) $mg['kiri'] }}in; }
    /* Format: A4, margin atas/bawah 1", kiri/kanan 1,25" (lihat margin_inci di config). Judul 16 pt, lainnya 12 pt. */
    body { font-family: 'Verdana', Helvetica, Arial, sans-serif; font-size: 12pt; line-height: 1.5; color: #000; }
    p { margin: 0 0 10pt 0; text-align: justify; }          /* jarak setelah paragraf (space after) */
    .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 18px; }
    .kop strong { font-size: 12pt; letter-spacing: 1px; }
    .sk-judul { text-align: center; font-size: 16pt; line-height: 1.3; text-decoration: underline; margin: 0 0 4pt 0; }
    .sk-nomor { text-align: center; margin-bottom: 14pt; }
    table.sk-peserta { width: 100%; border-collapse: collapse; margin: 0 0 10pt 0; line-height: 1.25; }
    table.sk-peserta th, table.sk-peserta td { border: 1px solid #000; padding: 6px 8px; text-align: center; vertical-align: middle; font-size: 12pt; }
    table.sk-peserta th { background: #efefef; }
    .sk-tengah { text-align: center; }
    .sk-ttd { margin-top: 18pt; }
    .sk-ttd p { text-align: left; }
    .sk-ruang-ttd { height: 70px; }
</style>
</head>
<body>

@if (! empty($cfg['kop']))
    <div class="kop"><strong>{{ $cfg['perusahaan'] }}</strong></div>
@endif

@include('surat.partials.keterangan-isi')

</body>
</html>

@extends('layouts.app')
@section('judul', 'Presensi Magang')

@push('css')
<style>
.cal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.cal-head b{font-size:14.5px}
.nav-bulan a{display:inline-block;width:26px;height:26px;line-height:26px;text-align:center;border:1px solid var(--bd);border-radius:8px;text-decoration:none;color:var(--nv);margin-left:6px}
.cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;text-align:center}
.cal-dow{font-size:10.5px;color:#9aa1b4;font-weight:700;margin-bottom:4px}
.cal-day{position:relative;aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;font-size:12.5px;border-radius:8px;background:#f4f6fb;color:var(--nv)}
.cal-day i{position:absolute;bottom:2px;font-style:normal;font-size:9px;font-weight:800}
.cal-day.st-hadir{background:#e7faf1}.cal-day.st-hadir i{color:var(--hj)}
.cal-day.st-izin{background:#fef3e2}.cal-day.st-izin i{color:var(--kn)}
.cal-day.st-sakit{background:#eaf1ff}.cal-day.st-sakit i{color:var(--bi)}
.cal-day.st-cuti{background:#f3e8ff}.cal-day.st-cuti i{color:#9333ea}
.cal-day.st-alpha{background:#fef2f2;color:var(--mr)}.cal-day.st-alpha i{color:var(--mr)}
.cal-day.st-perlu_acc{background:#fff7ed}.cal-day.st-perlu_acc i{color:#ea580c;font-size:12px}
.cal-day.st-progres i{color:#94a3b8;font-size:12px}
.legenda{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px;font-size:10.5px;color:var(--gy)}
.legenda .dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px}
.legenda .hadir{background:var(--hj)}.legenda .izin{background:var(--kn)}.legenda .sakit{background:var(--bi)}.legenda .alpha{background:var(--mr)}.legenda .kosong{background:#cbd5e1}
.tiles{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
.tile{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:12px;text-align:center}
.tile b{display:block;font-size:20px}.tile small{font-size:11px;color:var(--gy)}
.tile b.hijau{color:var(--hj)}.tile b.kuning{color:var(--kn)}.tile b.biru{color:var(--bi)}.tile b.merah{color:var(--mr)}

.cal-day.st-libur{background:transparent;color:#cbd5e1}
.cal-day.is-libur{background:#fee2e2;color:#b91c1c}
.cal-day.is-pengganti{box-shadow:inset 0 0 0 1.5px #6366f1}
.catatan-libur{margin-top:10px;font-size:11.5px;color:#64748b;line-height:1.5}
.catatan-libur b{color:#334155}
.catatan-libur .p b{color:#4f46e5}
.catatan-libur .l b{color:#b91c1c}
.legenda .progres{background:#94a3b8}.legenda .perlu{background:#ea580c}
.banner{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:14px;padding:12px 14px;margin-bottom:14px;font-size:12.5px;line-height:1.5}
.banner a{font-weight:700;color:#9a3412}
.banner.gagal{background:#fef2f2;border-color:#fecaca;color:var(--mr)}
.tugas-item{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid #f1f3f9}
.tugas-item:last-child{border-bottom:0}
.tugas-item b{display:block;font-size:13px;word-break:break-all}.tugas-item small{font-size:11px;color:var(--gy)}
.tugas-item a{font-size:12px;font-weight:700;color:var(--b1);text-decoration:none;white-space:nowrap}
.modal{position:fixed;inset:0;background:rgba(20,25,50,.45);display:none;align-items:center;justify-content:center;padding:16px;z-index:50}
.modal.buka{display:flex}
.modal .box{background:#fff;border-radius:20px;padding:22px;width:100%;max-width:380px}
.modal h2{margin:0 0 6px;font-size:17px}
.modal .info{font-size:12.5px;color:var(--gy);line-height:1.5;margin:0 0 12px}
.modal input[type=file]{width:100%;font-size:13px;margin-bottom:6px}
.modal .err{color:var(--mr);font-size:12.5px;min-height:18px;margin-bottom:8px}
.btn.abu{background:#e5e7eb;color:var(--nv)}
.persen{background:#fff;border:1px solid var(--bd);border-radius:18px;padding:18px 14px 14px;margin-bottom:16px;text-align:center;cursor:pointer;-webkit-tap-highlight-color:transparent;user-select:none}
.persen:active{transform:scale(.99)}
.ring{position:relative;width:132px;height:132px;margin:0 auto}
.ring svg{width:100%;height:100%;display:block}
.ring-isi{animation:isiRing .9s ease-out both}
@keyframes isiRing{from{stroke-dasharray:0 302}}
.ring b{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;color:var(--nv)}
.persen h3{margin:12px 0 2px;font-size:14px}
.persen small{display:block;font-size:11.5px;color:var(--gy);line-height:1.5}
.stat-hint{margin:-6px 0 16px;text-align:center;font-size:11px;color:#94a3b8;cursor:pointer}
@media (prefers-reduced-motion:reduce){.ring-isi{animation:none}}
</style>
@endpush

@section('konten')
<h1>Presensi Magang</h1>
<p class="sub">Rekap kehadiranmu bulan ini.</p>

@if (session('gagal_tugas'))<div class="banner gagal">{{ session('gagal_tugas') }}</div>@endif

@foreach ($laporanTertunda as $tertunda)
  <div class="banner">
    ⚠️ Laporan harian tanggal <b>{{ $tertunda->tanggal->translatedFormat('d F Y') }}</b> belum diisi.
    <a href="{{ route('laporan.form', $tertunda) }}">Isi sekarang</a>
  </div>
@endforeach

<div class="card">
  <div class="cal-head">
    <b>{{ $bulan->translatedFormat('F Y') }}</b>
    <div class="nav-bulan">
      <a href="{{ route('presensi.index', ['bulan' => $bulan->copy()->subMonth()->format('Y-m')]) }}">‹</a>
      <a href="{{ route('presensi.index', ['bulan' => $bulan->copy()->addMonth()->format('Y-m')]) }}">›</a>
    </div>
  </div>

  <div class="cal-grid cal-dow"><span>S</span><span>S</span><span>R</span><span>K</span><span>J</span><span>S</span><span>M</span></div>
  <div class="cal-grid">
    @for ($i = 0; $i < $bulan->copy()->startOfMonth()->dayOfWeekIso - 1; $i++)
      <span></span>
    @endfor
    @foreach ($hariDalamBulan as $tgl => $info)
      @php
        $khusus = \App\Support\KalenderKerja::infoLibur($tgl) ? 'is-libur' : (\App\Support\KalenderKerja::infoPengganti($tgl) ? 'is-pengganti' : '');
        $ketKhusus = \App\Support\KalenderKerja::keterangan($tgl);
      @endphp
      <span class="cal-day st-{{ $info['kode'] }} {{ $khusus }}" title="{{ \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d F Y') }}{{ $ketKhusus ? ' — ' . $ketKhusus : '' }}">
        {{ \Illuminate\Support\Carbon::parse($tgl)->day }}
        <i>{{ $info['tanda'] }}</i>
      </span>
    @endforeach
  </div>

  <div class="legenda">
    <span><i class="dot hadir"></i>Hadir</span>
    <span><i class="dot izin"></i>Izin</span>
    <span><i class="dot sakit"></i>Sakit</span>
    <span><i class="dot alpha"></i>Alpha</span>
    <span><i class="dot progres"></i>Baru 1 sesi (…)</span>
    <span><i class="dot perlu"></i>Menunggu persetujuan HRD (!)</span>
  </div>

  @php $catatanLibur = \App\Support\KalenderKerja::catatanBulan($bulan); @endphp
  @if (count($catatanLibur))
    <div class="catatan-libur">
      @foreach ($catatanLibur as $c)
        <div class="{{ $c['tipe'] === 'libur' ? 'l' : 'p' }}">📅 <b>{{ $c['tanggal'] }}</b> · {{ $c['teks'] }}</div>
      @endforeach
    </div>
  @endif
</div>

@php
  // Warna cincin mengikuti persentase: merah <=25, kuning <=50, hijau <=75, biru di atasnya.
  $warnaRing = $persenHadir <= 25 ? '#ff6b4f' : ($persenHadir <= 50 ? '#ffc93c' : ($persenHadir <= 75 ? '#a5cf4d' : '#4a90ff'));
  $kelilingRing = 2 * M_PI * 48;
  $isiRing = $kelilingRing * $persenHadir / 100;
@endphp

{{-- TAMPILAN AWAL: persentase kehadiran. Ketuk untuk melihat 4 kotak rincian. --}}
<div class="persen" id="persenView" role="button" tabindex="0" onclick="toggleStat()" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStat()}" aria-label="Persentase kehadiran {{ $persenHadir }} persen. Ketuk untuk melihat rincian hari.">
  <div class="ring">
    <svg viewBox="0 0 120 120" aria-hidden="true">
      <circle cx="60" cy="60" r="48" fill="none" stroke="#2e3347" stroke-width="16"/>
      @if($persenHadir > 0)
      <circle class="ring-isi" cx="60" cy="60" r="48" fill="none" stroke="{{ $warnaRing }}" stroke-width="16"
              stroke-dasharray="{{ number_format($isiRing, 2, '.', '') }} {{ number_format($kelilingRing, 2, '.', '') }}"
              transform="rotate(-90 60 60)"/>
      @endif
    </svg>
    <b>{{ $persenHadir }}%</b>
  </div>
  <h3>Persentase Kehadiran</h3>
  <small>
    @if($hariDihitung > 0)
      {{ $hariHadirPenuh }} hari hadir dari {{ $hariDihitung }} hari kerja ({{ $bulan->translatedFormat('F Y') }})
    @else
      Belum ada hari kerja yang dihitung di {{ $bulan->translatedFormat('F Y') }}
    @endif
    <br>Ketuk untuk melihat rincian hari
  </small>
</div>

{{-- SETELAH DITEKAN: 4 kotak rincian. Ketuk lagi untuk kembali ke persentase. --}}
<div id="tilesView" style="display:none" onclick="toggleStat()">
  <div class="tiles">
    <div class="tile"><b class="hijau">{{ $hitung['hadir'] }}</b><small>Hari Hadir</small></div>
    <div class="tile"><b class="kuning">{{ $hitung['izin'] }}</b><small>Hari Izin</small></div>
    <div class="tile"><b class="biru">{{ $hitung['sakit'] }}</b><small>Hari Sakit</small></div>
    <div class="tile"><b class="merah">{{ $hitung['alpha'] }}</b><small>Hari Alpha</small></div>
  </div>
  <p class="stat-hint">Ketuk untuk kembali ke persentase</p>
</div>

<a href="{{ route('presensi.scan') }}" class="btn">📷 Presensi Scan<small>Scan QR ID card untuk absen</small></a>
<a href="{{ route('laporan.riwayat') }}" class="btn-outline">📝 Riwayat Laporan<small>Lihat laporan harian yang sudah kamu kirim</small></a>
<button type="button" class="btn-outline" onclick="bukaUpload()">📎 Upload Tugas<small>Kirim tugas dari mentor (jpg, png, pdf, doc, docx; maks 2 MB)</small></button>
<a href="{{ route('portal.masuk', ['tujuan' => 'surat']) }}" class="btn-outline">📄 Surat Keterangan<small>Buka Portal Prakerin untuk melihat &amp; mengunduh surat keterangan prakerin</small></a>
<a href="{{ route('portal.masuk') }}" class="btn-outline">🏢 Portal Prakerin<small>Dashboard peserta: lowongan, riwayat, dan profil</small></a>

<div class="card" style="margin-top:16px">
  <b style="font-size:14px">Riwayat Tugas</b>
  @forelse ($riwayatTugas as $t)
    <div class="tugas-item">
      <div><b>{{ $t->nama_file_asli }}</b><small>{{ $t->created_at->translatedFormat('d F Y, H:i') }} · {{ $t->ukuran_kb }} KB</small></div>
      <a href="{{ route('tugas.unduh', $t) }}">Buka</a>
    </div>
  @empty
    <p style="font-size:12.5px;color:var(--gy);margin:10px 0 0">Belum ada tugas diunggah.</p>
  @endforelse
</div>

<div class="modal" id="mUpload" onclick="if(event.target===this)tutupUpload()">
  <div class="box">
    <h2>Upload Tugas</h2>
    <p class="info">Jenis file: jpg, png, pdf, doc, docx. Ukuran maksimal 2 MB.</p>
    <form method="POST" action="{{ route('tugas.simpan') }}" enctype="multipart/form-data" onsubmit="return cekSebelumKirim()">
      @csrf
      <input type="file" name="file" id="fileTugas" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" onchange="cekFileTugas()">
      <div class="err" id="errUpload"></div>
      <button class="btn" id="btnKirimTugas" type="submit" disabled>Unggah Tugas</button>
      <button class="btn abu" type="button" onclick="tutupUpload()" style="margin-top:8px">Batal</button>
    </form>
  </div>
</div>
@endsection

@push('js')
<script>
// Pemanasan GPS: minta lokasi presisi sejak beranda supaya saat peserta membuka Scan QR, GPS sudah "hangat"
// (di iPhone butuh belasan detik untuk turun dari posisi kasar ke akurasi tinggi). Hasilnya tidak dipakai/dikirim
// ke mana pun; hanya membangunkan GPS. Otomatis berhenti setelah 2 menit atau saat tab disembunyikan.
(function () {
  if (!navigator.geolocation || !document.querySelector('a[href*="presensi/scan"]')) return;
  var id = null;
  try {
    id = navigator.geolocation.watchPosition(function () {}, function () {}, { enableHighAccuracy: true, maximumAge: 0, timeout: 30000 });
  } catch (e) { return; }
  function henti() { if (id !== null) { navigator.geolocation.clearWatch(id); id = null; } }
  setTimeout(henti, 120000);
  document.addEventListener('visibilitychange', function () { if (document.hidden) henti(); });
})();

// Bolak-balik antara persentase kehadiran dan 4 kotak rincian hari.
function toggleStat() {
  const p = document.getElementById('persenView'), t = document.getElementById('tilesView');
  const tampilPersen = p.style.display !== 'none';
  p.style.display = tampilPersen ? 'none' : '';
  t.style.display = tampilPersen ? '' : 'none';
}

const MAKS_UKURAN_TUGAS = 2 * 1024 * 1024;
const EKSTENSI_BOLEH = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
const elFile = () => document.getElementById('fileTugas');

function bukaUpload() {
  elFile().value = ''; document.getElementById('errUpload').textContent = '';
  document.getElementById('btnKirimTugas').disabled = true;
  document.getElementById('mUpload').classList.add('buka');
}
function tutupUpload() { document.getElementById('mUpload').classList.remove('buka'); }
// Pengecekan di sini hanya untuk kenyamanan -- pemeriksaan sebenarnya dilakukan di server.
function cekFileTugas() {
  const f = elFile().files[0], err = document.getElementById('errUpload'), btn = document.getElementById('btnKirimTugas');
  err.textContent = ''; btn.disabled = true;
  if (!f) return;
  const ekstensi = f.name.split('.').pop().toLowerCase();
  if (!EKSTENSI_BOLEH.includes(ekstensi)) { err.textContent = 'Jenis file tidak didukung. Gunakan jpg, png, pdf, doc, atau docx.'; return; }
  if (f.size > MAKS_UKURAN_TUGAS) { err.textContent = `File terlalu besar (${(f.size / 1024 / 1024).toFixed(2)} MB). Maksimal 2 MB.`; return; }
  btn.disabled = false;
}
function cekSebelumKirim() {
  const btn = document.getElementById('btnKirimTugas');
  btn.disabled = true; btn.textContent = 'Mengunggah...';
  return true;
}
</script>
@endpush
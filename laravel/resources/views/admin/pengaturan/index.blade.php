@extends('layouts.admin-portal')

@section('title', 'Pengaturan Situs - Admin Portal PT Mekar Armada Jaya')

@section('content')
@php
    $inp = 'w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue';
    $lbl = 'block text-xs font-semibold text-slate-700 mb-1';
    $file = 'w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs file:mr-3 file:px-3 file:py-1 file:rounded-md file:border-0 file:bg-slate-100 file:text-[11px] file:font-semibold';
    $btn = 'px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue shadow-sm hover:opacity-90 transition';
    $tabs = [
        'banner'      => ['Banner', 'fa-panorama'],
        'tentang'     => ['Tentang Perusahaan', 'fa-building'],
        'persyaratan' => ['Persyaratan Umum', 'fa-list-check'],
        'galeri'      => ['Galeri Magang', 'fa-images'],
        'footer'      => ['Footer', 'fa-shoe-prints'],
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Situs</h1>
            <p class="text-xs text-slate-500 mt-1">Atur isi halaman publik (beranda, popup persyaratan, dan footer) tanpa mengubah kode.</p>
        </div>
        <a href="{{ route('beranda') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition inline-flex items-center gap-2 whitespace-nowrap">
            <i class="fa-solid fa-arrow-up-right-from-square text-brand-blue"></i> Lihat Halaman Publik
        </a>
    </div>

    {{-- Tab --}}
    <div class="flex gap-1 overflow-x-auto border-b border-slate-200">
        @foreach ($tabs as $kode => [$nama, $ikon])
            <a href="{{ route('admin.pengaturan.index', ['tab' => $kode]) }}"
               class="px-4 py-2.5 text-xs font-bold whitespace-nowrap border-b-2 -mb-px transition inline-flex items-center gap-2 {{ $tab === $kode ? 'border-brand-blue text-brand-blue' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                <i class="fa-solid {{ $ikon }}"></i> {{ $nama }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">

        {{-- ================= BANNER ================= --}}
        @if ($tab === 'banner')
            <form method="POST" action="{{ route('admin.pengaturan.banner') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf @method('PUT')
                <p class="text-sm font-bold text-slate-900">Banner (bagian paling atas beranda)</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Teks lencana kecil <span class="text-rose-500">*</span></label>
                        <input type="text" name="badge" maxlength="60" required value="{{ old('badge', $s['banner.badge']) }}" class="{{ $inp }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Teks tombol <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(mengarah ke daftar lowongan)</span></label>
                        <input type="text" name="tombol" maxlength="40" required value="{{ old('tombol', $s['banner.tombol']) }}" class="{{ $inp }}">
                    </div>
                </div>

                <div class="space-y-3">
                    <p class="{{ $lbl }} mb-0">Judul besar (3 baris: hitam, biru, merah)</p>
                    <input type="text" name="judul_awal" maxlength="120" required value="{{ old('judul_awal', $s['banner.judul_awal']) }}" placeholder="Baris 1 (hitam)" class="{{ $inp }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="judul_biru" maxlength="80" value="{{ old('judul_biru', $s['banner.judul_biru']) }}" placeholder="Baris 2 (biru, boleh kosong)" class="{{ $inp }}">
                        <input type="text" name="judul_merah" maxlength="80" value="{{ old('judul_merah', $s['banner.judul_merah']) }}" placeholder="Baris 2 (merah, boleh kosong)" class="{{ $inp }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}">Kalimat di bawah judul</label>
                    <textarea name="subjudul" rows="2" maxlength="250" class="{{ $inp }}">{{ old('subjudul', $s['banner.subjudul']) }}</textarea>
                </div>

                <div>
                    <label class="{{ $lbl }}">Gambar latar banner <span class="font-normal text-slate-400">(opsional, JPG/PNG/WEBP maks 4 MB; pakai foto yang terang agar tulisan tetap terbaca)</span></label>
                    @if ($s['banner.gambar'])
                        <div class="flex items-center gap-3 mb-2">
                            <img src="{{ \App\Models\PengaturanSitus::urlGambar($s['banner.gambar']) }}" alt="Banner saat ini" class="h-20 w-36 object-cover rounded-lg border border-slate-200">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="hapus_gambar" value="1" class="rounded border-slate-300"> Hapus gambar (kembali ke latar polos)</label>
                        </div>
                    @endif
                    <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="{{ $file }}">
                </div>

                <div class="flex justify-end"><button type="submit" class="{{ $btn }}">Simpan Banner</button></div>
            </form>
        @endif

        {{-- ================= TENTANG PERUSAHAAN ================= --}}
        @if ($tab === 'tentang')
            <form method="POST" action="{{ route('admin.pengaturan.tentang') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf @method('PUT')
                <p class="text-sm font-bold text-slate-900">Tentang Perusahaan</p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Label kecil <span class="text-rose-500">*</span></label>
                        <input type="text" name="label" maxlength="60" required value="{{ old('label', $s['tentang.label']) }}" class="{{ $inp }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $lbl }}">Judul <span class="text-rose-500">*</span></label>
                        <input type="text" name="judul" maxlength="160" required value="{{ old('judul', $s['tentang.judul']) }}" class="{{ $inp }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $lbl }}">Deskripsi <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(pisahkan paragraf dengan satu baris kosong)</span></label>
                    <textarea name="deskripsi" rows="9" maxlength="3000" required class="{{ $inp }}">{{ old('deskripsi', $s['tentang.deskripsi']) }}</textarea>
                </div>

                <div>
                    <label class="{{ $lbl }}">Foto perusahaan <span class="font-normal text-slate-400">(JPG/PNG/WEBP maks 4 MB; tampil di sisi kiri deskripsi)</span></label>
                    @if ($s['tentang.foto'])
                        <div class="flex items-center gap-3 mb-2">
                            <img src="{{ \App\Models\PengaturanSitus::urlGambar($s['tentang.foto']) }}" alt="Foto saat ini" class="h-24 w-40 object-cover rounded-lg border border-slate-200">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="hapus_foto" value="1" class="rounded border-slate-300"> Hapus foto (kembali ke kotak placeholder)</label>
                        </div>
                    @endif
                    <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="{{ $file }}">
                </div>

                <div class="flex justify-end"><button type="submit" class="{{ $btn }}">Simpan</button></div>
            </form>
        @endif

        {{-- ================= PERSYARATAN UMUM ================= --}}
        @if ($tab === 'persyaratan')
            @php $butir = old('butir', $s['persyaratan.butir']); @endphp
            <form method="POST" action="{{ route('admin.pengaturan.persyaratan') }}" class="space-y-5" id="formSyarat">
                @csrf @method('PUT')
                <div>
                    <p class="text-sm font-bold text-slate-900">Persyaratan Umum</p>
                    <p class="text-xs text-slate-500 mt-1">Tampil di beranda <strong>dan</strong> di popup yang muncul setiap pelamar akan mengirim lamaran.</p>
                </div>

                <div>
                    <label class="{{ $lbl }}">Judul <span class="text-rose-500">*</span></label>
                    <input type="text" name="judul" maxlength="60" required value="{{ old('judul', $s['persyaratan.judul']) }}" class="{{ $inp }} sm:max-w-sm">
                </div>

                <div>
                    <label class="{{ $lbl }}">Daftar persyaratan <span class="font-normal text-slate-400">(maks 20 butir, nomor otomatis)</span></label>
                    <div id="daftarButir" class="space-y-2">
                        @foreach ($butir as $b)
                            <div class="butir flex items-center gap-2">
                                <span class="no w-6 text-right text-xs font-bold text-brand-red"></span>
                                <input type="text" name="butir[]" maxlength="300" value="{{ $b }}" class="{{ $inp }}">
                                <button type="button" data-aksi="naik" title="Naik" class="w-8 h-8 shrink-0 rounded-lg text-slate-500 hover:bg-slate-100"><i class="fa-solid fa-arrow-up text-xs"></i></button>
                                <button type="button" data-aksi="turun" title="Turun" class="w-8 h-8 shrink-0 rounded-lg text-slate-500 hover:bg-slate-100"><i class="fa-solid fa-arrow-down text-xs"></i></button>
                                <button type="button" data-aksi="hapus" title="Hapus" class="w-8 h-8 shrink-0 rounded-lg text-rose-500 hover:bg-rose-50"><i class="fa-solid fa-trash-can text-xs"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="tambahButir" class="mt-3 px-3 py-1.5 rounded-lg text-xs font-bold text-brand-blue bg-blue-50 hover:bg-blue-100 transition"><i class="fa-solid fa-plus mr-1"></i> Tambah persyaratan</button>
                </div>

                <div class="flex justify-end"><button type="submit" class="{{ $btn }}">Simpan Persyaratan</button></div>
            </form>

            <script>
                (function () {
                    const daftar = document.getElementById('daftarButir');
                    const nomori = () => daftar.querySelectorAll('.butir').forEach((el, i) => { el.querySelector('.no').textContent = (i + 1) + '.'; });
                    daftar.addEventListener('click', (e) => {
                        const tombol = e.target.closest('button[data-aksi]');
                        if (!tombol) return;
                        const baris = tombol.closest('.butir');
                        if (tombol.dataset.aksi === 'hapus') baris.remove();
                        if (tombol.dataset.aksi === 'naik' && baris.previousElementSibling) daftar.insertBefore(baris, baris.previousElementSibling);
                        if (tombol.dataset.aksi === 'turun' && baris.nextElementSibling) daftar.insertBefore(baris.nextElementSibling, baris);
                        nomori();
                    });
                    document.getElementById('tambahButir').addEventListener('click', () => {
                        if (daftar.querySelectorAll('.butir').length >= 20) return;
                        const baru = daftar.querySelector('.butir').cloneNode(true);
                        baru.querySelector('input').value = '';
                        daftar.appendChild(baru);
                        nomori();
                        baru.querySelector('input').focus();
                    });
                    nomori();
                })();
            </script>
        @endif

        {{-- ================= GALERI ================= --}}
        @if ($tab === 'galeri')
            <div class="space-y-8">
                <form method="POST" action="{{ route('admin.pengaturan.galeri.judul') }}" class="space-y-4">
                    @csrf @method('PUT')
                    <p class="text-sm font-bold text-slate-900">Judul bagian galeri</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="{{ $lbl }}">Label kecil</label>
                            <input type="text" name="label" maxlength="60" required value="{{ old('label', $s['galeri.label']) }}" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Judul</label>
                            <input type="text" name="judul" maxlength="100" required value="{{ old('judul', $s['galeri.judul']) }}" class="{{ $inp }}">
                        </div>
                        <div><button type="submit" class="{{ $btn }}">Simpan Judul</button></div>
                    </div>
                </form>

                <form method="POST" action="{{ route('admin.pengaturan.galeri.tambah') }}" enctype="multipart/form-data" class="space-y-3 border-t border-slate-100 pt-6">
                    @csrf
                    <p class="text-sm font-bold text-slate-900">Tambah foto</p>
                    <input type="file" name="foto[]" multiple required accept="image/png,image/jpeg,image/webp" class="{{ $file }}">
                    <p class="text-[11px] text-slate-400">Bisa pilih beberapa foto sekaligus (maks 12 per unggah, tiap foto maks 4 MB). Foto besar otomatis diperkecil agar halaman tetap ringan.</p>
                    <button type="submit" class="{{ $btn }}"><i class="fa-solid fa-upload mr-1"></i> Unggah</button>
                </form>

                <div class="border-t border-slate-100 pt-6">
                    <p class="text-sm font-bold text-slate-900 mb-1">Foto di galeri ({{ $galeri->count() }})</p>
                    <p class="text-[11px] text-slate-400 mb-4">Urutan tampil: angka urutan terkecil di paling depan.</p>

                    @if ($galeri->isEmpty())
                        <p class="text-xs text-slate-400 italic">Belum ada foto. Selama kosong, beranda menampilkan 4 kotak placeholder.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($galeri as $g)
                                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                                    <img src="{{ $g->url() }}" alt="{{ $g->keterangan }}" loading="lazy" class="w-full h-40 object-cover">
                                    <form method="POST" action="{{ route('admin.pengaturan.galeri.ubah', $g) }}" class="p-3 space-y-2">
                                        @csrf @method('PUT')
                                        <input type="text" name="keterangan" maxlength="150" value="{{ $g->keterangan }}" placeholder="Keterangan foto (opsional)" class="{{ $inp }} !text-xs">
                                        <div class="flex items-center gap-2">
                                            <label class="text-[11px] font-semibold text-slate-600">Urutan</label>
                                            <input type="number" name="urutan" min="0" max="9999" required value="{{ $g->urutan }}" class="{{ $inp }} !text-xs !w-20">
                                            <button type="submit" class="ml-auto px-3 py-1.5 rounded-lg text-[11px] font-bold text-white bg-slate-900 hover:bg-brand-blue transition">Simpan</button>
                                        </div>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pengaturan.galeri.hapus', $g) }}" onsubmit="return confirm('Hapus foto ini dari galeri?');" class="px-3 pb-3 text-right">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline"><i class="fa-solid fa-trash-can mr-1"></i> Hapus</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- ================= FOOTER ================= --}}
        @if ($tab === 'footer')
            <form method="POST" action="{{ route('admin.pengaturan.footer') }}" class="space-y-5">
                @csrf @method('PUT')
                <p class="text-sm font-bold text-slate-900">Footer (bagian paling bawah semua halaman publik)</p>

                <div>
                    <label class="{{ $lbl }}">Deskripsi singkat di bawah logo <span class="text-rose-500">*</span></label>
                    <textarea name="deskripsi" rows="2" maxlength="300" required class="{{ $inp }}">{{ old('deskripsi', $s['footer.deskripsi']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $lbl }}">WhatsApp <span class="font-normal text-slate-400">(nomor, mis. 081217609906 atau +6281217609906)</span></label>
                        <input type="text" name="whatsapp" maxlength="40" value="{{ old('whatsapp', $s['footer.whatsapp']) }}" class="{{ $inp }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Email</label>
                        <input type="email" name="email" maxlength="120" value="{{ old('email', $s['footer.email']) }}" class="{{ $inp }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Link LinkedIn</label>
                        <input type="url" name="linkedin" maxlength="255" value="{{ old('linkedin', $s['footer.linkedin']) }}" placeholder="https://www.linkedin.com/company/..." class="{{ $inp }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Link Instagram</label>
                        <input type="url" name="instagram" maxlength="255" value="{{ old('instagram', $s['footer.instagram']) }}" placeholder="https://www.instagram.com/..." class="{{ $inp }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Link YouTube</label>
                        <input type="url" name="youtube" maxlength="255" value="{{ old('youtube', $s['footer.youtube']) }}" placeholder="https://www.youtube.com/@..." class="{{ $inp }}">
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 -mt-2">Kolom yang dikosongkan tidak ditampilkan di footer.</p>

                <div>
                    <label class="{{ $lbl }}">Alamat</label>
                    <textarea name="alamat" rows="2" maxlength="300" class="{{ $inp }}">{{ old('alamat', $s['footer.alamat']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Teks hak cipta (kiri bawah) <span class="text-rose-500">*</span></label>
                        <input type="text" name="hak_cipta" maxlength="150" required value="{{ old('hak_cipta', $s['footer.hak_cipta']) }}" class="{{ $inp }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Teks kanan bawah</label>
                        <input type="text" name="tagline" maxlength="120" value="{{ old('tagline', $s['footer.tagline']) }}" class="{{ $inp }}">
                    </div>
                </div>

                <div class="flex justify-end"><button type="submit" class="{{ $btn }}">Simpan Footer</button></div>
            </form>
        @endif
    </div>
</div>
@endsection

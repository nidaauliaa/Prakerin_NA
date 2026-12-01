@extends('layouts.admin-portal')

@php $edit = $form->exists; @endphp
@section('title', ($edit ? 'Edit' : 'Buat') . ' Form Penilaian - Admin Portal PT Mekar Armada Jaya')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('admin.penilaian.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand-blue"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali</a>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">{{ $edit ? 'Edit Form Penilaian' : 'Buat Form Penilaian' }}</h1>
        <p class="text-xs text-slate-500 mt-1">Pertanyaan bertipe <strong>skala</strong> dijawab dengan memilih angka 1 sampai skala tertinggi, lalu dijumlahkan menjadi total skor. Pertanyaan bertipe <strong>teks</strong> dijawab dengan tulisan dan tidak ikut dihitung.</p>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl text-xs bg-rose-50 text-rose-800 border border-rose-200">
            <strong>Mohon periksa kembali:</strong>
            <ul class="list-disc ml-4 mt-1 space-y-0.5">
                @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('admin.penilaian.update', $form) : route('admin.penilaian.store') }}" class="space-y-6">
        @csrf
        @if ($edit) @method('PUT') @endif

        {{-- Judul, banner, pengaturan umum --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Judul Form <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" required maxlength="150" value="{{ old('judul', $form->judul) }}"
                       class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Petunjuk untuk penilai <span class="text-slate-400 font-normal">(opsional)</span></label>
                <textarea name="deskripsi" rows="2" maxlength="1000" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">{{ old('deskripsi', $form->deskripsi) }}</textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Banner <span class="text-slate-400 font-normal">(opsional, JPG/PNG/WEBP, maks 2 MB)</span></label>
                @if ($edit && $form->banner)
                    <img src="{{ $form->bannerUrl() }}" alt="Banner" class="max-h-32 rounded-lg border border-slate-200 mb-2">
                    <label class="flex items-center gap-2 text-slate-600 mb-2">
                        <input type="checkbox" name="hapus_banner" value="1" class="rounded border-slate-300"> Hapus banner ini
                    </label>
                @endif
                <input type="file" name="banner" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-slate-600 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:bg-slate-900 file:text-white file:font-bold">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Daftar peserta yang tampil</label>
                    <select name="departemen_id" id="pilihDept" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        <option value="">Semua departemen</option>
                        @foreach ($departemen as $d)
                            <option value="{{ $d->id }}" @selected((string) old('departemen_id', $form->departemen_id) === (string) $d->id)>{{ $d->nama }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Pilih departemen: daftar peserta di bawah otomatis menyesuaikan, dan penilai hanya melihat peserta di departemennya.</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        <option value="dibuka" @selected(old('status', $form->status) === 'dibuka')>Dibuka (link bisa diisi)</option>
                        <option value="ditutup" @selected(old('status', $form->status) === 'ditutup')>Ditutup</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Peserta yang dinilai --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <h2 class="text-sm font-bold text-slate-900">Peserta yang Dinilai</h2>
                <span id="infoPeserta" class="text-[11px] font-bold text-brand-blue"></span>
            </div>
            <p class="text-[11px] text-slate-400 mb-3">Centang peserta yang boleh dinilai lewat form ini. <strong>Tidak ada yang dicentang = semua peserta</strong> (disaring departemen di atas bila dipilih). Peserta yang sudah dinilai otomatis hilang dari daftar penilai.</p>
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <input type="text" id="cariPeserta" placeholder="Cari nama / sekolah / departemen..." class="flex-1 min-w-[12rem] px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                <button type="button" onclick="centangTampil(true)" class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">Centang yang tampil</button>
                <button type="button" onclick="centangTampil(false)" class="px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition">Kosongkan</button>
            </div>
            <div id="daftarPeserta" class="max-h-72 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100">
                @forelse ($daftarPeserta as $p)
                    <label class="peserta-baris flex items-center gap-3 px-3 py-2 hover:bg-slate-50 cursor-pointer" data-dept="{{ $p->departemen_id }}" data-cari="{{ mb_strtolower($p->nama . ' ' . $p->asal_sekolah . ' ' . $p->jurusan . ' ' . ($p->departemen?->nama ?? '')) }}">
                        <input type="checkbox" name="peserta_ids[]" value="{{ $p->id }}" class="rounded border-slate-300" onchange="hitungPeserta()" @checked(in_array($p->id, $terpilih, true))>
                        <span class="flex-1">
                            <span class="font-semibold text-slate-800">{{ $p->nama }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $p->asal_sekolah }}{{ $p->jurusan ? ' · ' . $p->jurusan : '' }}{{ $p->departemen ? ' · ' . $p->departemen->nama : '' }}</span>
                        </span>
                        @if ($p->status_magang !== 'ACTIVE') <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold">Tidak aktif</span> @endif
                    </label>
                @empty
                    <p class="p-4 text-center text-slate-400">Belum ada data peserta.</p>
                @endforelse
                <p id="pesertaKosong" class="hidden p-4 text-center text-slate-400">Tidak ada peserta di departemen ini.</p>
            </div>
        </div>

        {{-- Skala --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4 text-xs">
            <h2 class="text-sm font-bold text-slate-900">Skala Jawaban</h2>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Judul bagian pertanyaan <span class="text-rose-500">*</span></label>
                <input type="text" name="bagian" required maxlength="150" value="{{ old('bagian', $form->bagian) }}"
                       class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Skala tertinggi <span class="text-rose-500">*</span></label>
                    <input type="number" name="skala_maks" required min="2" max="10" value="{{ old('skala_maks', $form->skala_maks) }}"
                           class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    <p class="text-[11px] text-slate-400 mt-1">Pilihan jawaban 1 sampai angka ini.</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tulisan sisi kiri <span class="text-rose-500">*</span></label>
                    <input type="text" name="label_min" required maxlength="50" value="{{ old('label_min', $form->label_min) }}"
                           class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tulisan sisi kanan <span class="text-rose-500">*</span></label>
                    <input type="text" name="label_maks" required maxlength="50" value="{{ old('label_maks', $form->label_maks) }}"
                           class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                </div>
            </div>
        </div>

        {{-- Pertanyaan --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 text-xs">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-sm font-bold text-slate-900">Pertanyaan</h2>
                <div class="flex gap-2">
                    <button type="button" onclick="tambahButir({tipe: 'skala', wajib: 1})" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-brand-blue text-white font-bold transition"><i class="fa-solid fa-plus mr-1"></i> Skala</button>
                    <button type="button" onclick="tambahButir({tipe: 'teks', wajib: 1})" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition"><i class="fa-solid fa-plus mr-1"></i> Teks</button>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mb-4">Urutan di sini = urutan yang dilihat penilai. Minimal satu pertanyaan bertipe skala.</p>
            <div id="daftarButir" class="space-y-3"></div>
        </div>

        {{-- Predikat --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 text-xs">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-sm font-bold text-slate-900">Aturan Predikat</h2>
                <button type="button" onclick="tambahAturan()" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-brand-blue text-white font-bold transition"><i class="fa-solid fa-plus mr-1"></i> Predikat</button>
            </div>
            <p class="text-[11px] text-slate-400 mb-4">Predikat ditentukan dari <strong>total skor</strong> semua pertanyaan skala. Batas bawah adalah total terendah untuk mendapat predikat itu; predikat terendah harus berbatas bawah 0.</p>
            <p id="infoMaks" class="text-[11px] font-semibold text-slate-600 mb-3"></p>
            <div id="daftarAturan" class="space-y-2"></div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.penilaian.index') }}" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200 transition">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue shadow-sm flex items-center gap-1">
                <i class="fa-solid fa-floppy-disk"></i> {{ $edit ? 'Simpan Perubahan' : 'Buat Form' }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const dataButir  = @json(array_values($kriteria));
    const dataAturan = @json(array_values($aturan));
    const wadahButir = document.getElementById('daftarButir');
    const wadahAturan = document.getElementById('daftarAturan');
    let nButir = 0, nAturan = 0;

    function tambahButir(d = {}) {
        const i = nButir++;
        const baris = document.createElement('div');
        baris.className = 'butir border border-slate-200 rounded-xl p-3 bg-slate-50/60';
        baris.innerHTML = `
            <input type="hidden" name="kriteria[${i}][id]" class="f-id">
            <div class="grid grid-cols-12 gap-3 items-start">
                <div class="col-span-12">
                    <label class="block font-semibold text-slate-600 mb-1">Pertanyaan <span class="text-rose-500">*</span></label>
                    <input type="text" name="kriteria[${i}][nama]" required maxlength="255" class="f-nama w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <label class="block font-semibold text-slate-600 mb-1">Keterangan <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <input type="text" name="kriteria[${i}][keterangan]" maxlength="255" class="f-ket w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm">
                </div>
                <div class="col-span-6 sm:col-span-3">
                    <label class="block font-semibold text-slate-600 mb-1">Tipe jawaban</label>
                    <select name="kriteria[${i}][tipe]" class="f-tipe w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm" onchange="hitungMaks()">
                        <option value="skala">Skala (angka)</option>
                        <option value="teks">Teks</option>
                    </select>
                </div>
                <div class="col-span-4 sm:col-span-2 pt-6">
                    <input type="hidden" name="kriteria[${i}][wajib]" value="0">
                    <label class="flex items-center gap-1.5 text-slate-600"><input type="checkbox" name="kriteria[${i}][wajib]" value="1" class="f-wajib rounded border-slate-300"> Wajib</label>
                </div>
                <div class="col-span-2 sm:col-span-1 pt-6 text-right">
                    <button type="button" onclick="hapusButir(this)" class="text-rose-500 hover:text-rose-700" title="Hapus pertanyaan"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>`;
        baris.querySelector('.f-id').value = d.id ?? '';
        baris.querySelector('.f-nama').value = d.nama ?? '';
        baris.querySelector('.f-ket').value = d.keterangan ?? '';
        baris.querySelector('.f-tipe').value = d.tipe ?? 'skala';
        baris.querySelector('.f-wajib').checked = String(d.wajib ?? 1) !== '0' && d.wajib !== false;
        wadahButir.appendChild(baris);
        hitungMaks();
    }

    function hapusButir(tombol) {
        if (wadahButir.querySelectorAll('.butir').length <= 1) { alert('Minimal harus ada satu pertanyaan.'); return; }
        tombol.closest('.butir').remove();
        hitungMaks();
    }

    function tambahAturan(d = {}) {
        const i = nAturan++;
        const baris = document.createElement('div');
        baris.className = 'aturan grid grid-cols-12 gap-3 items-end';
        baris.innerHTML = `
            <div class="col-span-12 sm:col-span-5">
                <label class="block font-semibold text-slate-600 mb-1">Nama predikat</label>
                <input type="text" name="aturan[${i}][label]" required maxlength="40" class="a-label w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="col-span-5 sm:col-span-3">
                <label class="block font-semibold text-slate-600 mb-1">Kode <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input type="text" name="aturan[${i}][kode]" maxlength="5" class="a-kode w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm uppercase">
            </div>
            <div class="col-span-5 sm:col-span-3">
                <label class="block font-semibold text-slate-600 mb-1">Batas bawah total</label>
                <input type="number" name="aturan[${i}][min]" required min="0" max="1000" class="a-min w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="col-span-2 sm:col-span-1 text-right pb-2">
                <button type="button" onclick="hapusAturan(this)" class="text-rose-500 hover:text-rose-700" title="Hapus predikat"><i class="fa-solid fa-trash"></i></button>
            </div>`;
        baris.querySelector('.a-label').value = d.label ?? '';
        baris.querySelector('.a-kode').value = d.kode ?? '';
        baris.querySelector('.a-min').value = d.min ?? '';
        wadahAturan.appendChild(baris);
    }

    function hapusAturan(tombol) {
        if (wadahAturan.querySelectorAll('.aturan').length <= 2) { alert('Minimal harus ada dua predikat.'); return; }
        tombol.closest('.aturan').remove();
    }

    const pilihDept = document.getElementById('pilihDept');
    const barisPeserta = () => document.querySelectorAll('#daftarPeserta .peserta-baris');

    // Tampilkan hanya peserta di departemen terpilih (semua bila "Semua departemen") yang cocok dengan kata cari.
    function saringPeserta(bersihkanTersembunyi = false) {
        const q = document.getElementById('cariPeserta').value.trim().toLowerCase();
        const dept = pilihDept.value;
        barisPeserta().forEach(b => {
            const cocokDept = !dept || b.dataset.dept === dept;
            b.style.display = cocokDept && b.dataset.cari.includes(q) ? '' : 'none';
            // Ganti departemen: centang peserta dari departemen lain dilepas supaya tidak ikut tersimpan.
            if (bersihkanTersembunyi && !cocokDept) b.querySelector('input').checked = false;
        });
        const kosong = document.getElementById('pesertaKosong');
        kosong.classList.toggle('hidden', [...barisPeserta()].some(b => b.style.display !== 'none'));
        hitungPeserta();
    }
    function hitungPeserta() {
        const dipilih = document.querySelectorAll('#daftarPeserta input[type=checkbox]:checked').length;
        const tampil = [...barisPeserta()].filter(b => b.style.display !== 'none').length;
        const dept = pilihDept.value ? pilihDept.options[pilihDept.selectedIndex].text : '';
        document.getElementById('infoPeserta').textContent = dipilih
            ? `${dipilih} peserta dipilih`
            : (dept ? `Semua peserta ${dept} (${tampil})` : 'Semua peserta');
    }
    function centangTampil(nilai) {
        barisPeserta().forEach(b => {
            if (!nilai || b.style.display !== 'none') b.querySelector('input').checked = nilai;
        });
        hitungPeserta();
    }
    document.getElementById('cariPeserta').addEventListener('input', () => saringPeserta());
    pilihDept.addEventListener('change', () => saringPeserta(true));
    saringPeserta();

    function hitungMaks() {
        const jml = [...wadahButir.querySelectorAll('.f-tipe')].filter(s => s.value === 'skala').length;
        const skala = parseInt(document.querySelector('[name=skala_maks]').value) || 0;
        document.getElementById('infoMaks').textContent = `${jml} pertanyaan skala × skala ${skala} = total maksimal ${jml * skala}`;
    }
    document.querySelector('[name=skala_maks]').addEventListener('input', hitungMaks);

    (dataButir.length ? dataButir : [{}]).forEach(tambahButir);
    (dataAturan.length ? dataAturan : [{min: 0}, {}]).forEach(tambahAturan);
</script>
@endpush
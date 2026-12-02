@extends('layouts.admin-portal')

@section('title', 'Penandatangan Surat - Admin Portal PT Mekar Armada Jaya')

@section('content')
@php
    $inp = 'w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue';
    $lbl = 'block text-[11px] font-semibold text-slate-700 mb-1';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Penandatangan Surat</h1>
            <p class="text-xs text-slate-500 mt-1">Daftar orang yang bisa dipilih sebagai penandatangan Surat Balasan Ijin Prakerin, lengkap dengan gambar TTD masing-masing.</p>
        </div>
        <a href="{{ route('admin.lamaran.index', ['status' => 'diterima']) }}" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition inline-flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Lamaran
        </a>
    </div>

    {{-- Tambah penandatangan --}}
    <form method="POST" action="{{ route('admin.penandatangan.store') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
        @csrf
        <p class="text-sm font-bold text-slate-900"><i class="fa-solid fa-user-plus text-brand-blue mr-1"></i> Tambah Penandatangan</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <label class="{{ $lbl }}">Nama <span class="text-rose-500">*</span></label>
                <input type="text" name="nama" required maxlength="150" value="{{ old('nama') }}" placeholder="mis. Bambang Sulistiyo" class="{{ $inp }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Jabatan <span class="text-rose-500">*</span></label>
                <input type="text" name="jabatan" required maxlength="150" value="{{ old('jabatan') }}" placeholder="mis. HC Dev. &amp; SHE Manager" class="{{ $inp }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Gambar TTD <span class="font-normal text-slate-400">(opsional, PNG/JPG maks 1 MB)</span></label>
                <input type="file" name="ttd" accept="image/png,image/jpeg" class="{{ $inp }} file:mr-3 file:px-3 file:py-1 file:rounded-md file:border-0 file:bg-slate-100 file:text-[11px] file:font-semibold">
            </div>
        </div>
        <div class="flex items-center justify-between gap-3">
            <p class="text-[11px] text-slate-400">Disarankan PNG berlatar transparan agar menyatu dengan surat.</p>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue shadow-sm">Tambah</button>
        </div>
    </form>

    {{-- Daftar --}}
    <div class="space-y-4">
        @forelse ($daftar as $p)
            <div class="bg-white rounded-2xl border {{ $p->aktif ? 'border-slate-200/80' : 'border-slate-200 opacity-70' }} shadow-sm p-5">
                <form method="POST" action="{{ route('admin.penandatangan.update', $p) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-bold text-slate-900">
                            {{ $p->nama }}
                            @unless ($p->aktif)<span class="ml-2 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-600">Nonaktif</span>@endunless
                        </p>
                        <span class="text-[11px] text-slate-400">dipakai di {{ $p->surat_count }} surat</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="{{ $lbl }}">Nama</label>
                            <input type="text" name="nama" required maxlength="150" value="{{ $p->nama }}" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Jabatan</label>
                            <input type="text" name="jabatan" required maxlength="150" value="{{ $p->jabatan }}" class="{{ $inp }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">{{ $p->punyaTtd() ? 'Ganti gambar TTD' : 'Gambar TTD' }} <span class="font-normal text-slate-400">(PNG/JPG maks 1 MB)</span></label>
                            <input type="file" name="ttd" accept="image/png,image/jpeg" class="{{ $inp }} file:mr-3 file:px-3 file:py-1 file:rounded-md file:border-0 file:bg-slate-100 file:text-[11px] file:font-semibold">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-4">
                            @if ($p->punyaTtd())
                                <div class="flex items-center gap-2">
                                    <img src="{{ route('admin.penandatangan.ttd', $p) }}?v={{ $p->updated_at->timestamp }}" alt="TTD {{ $p->nama }}" class="h-12 w-auto border border-dashed border-slate-300 rounded-lg bg-white p-1">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600"><input type="checkbox" name="hapus_ttd" value="1" class="rounded border-slate-300"> Hapus gambar TTD</label>
                                </div>
                            @else
                                <span class="text-[11px] text-amber-600"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada gambar TTD</span>
                            @endif
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600"><input type="checkbox" name="aktif" value="1" @checked($p->aktif) class="rounded border-slate-300"> Aktif (muncul di pilihan)</label>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-brand-blue transition">Simpan</button>
                        </div>
                    </div>
                </form>

                @if ($p->surat_count === 0)
                    <form method="POST" action="{{ route('admin.penandatangan.destroy', $p) }}" onsubmit="return confirm('Hapus penandatangan ini?');" class="mt-3 text-right">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline"><i class="fa-solid fa-trash-can mr-1"></i> Hapus</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-400 italic">Belum ada penandatangan.</p>
        @endforelse
    </div>
</div>
@endsection

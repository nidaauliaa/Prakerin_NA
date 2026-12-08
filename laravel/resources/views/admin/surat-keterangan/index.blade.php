@extends('layouts.admin-portal')

@section('title', 'Surat Keterangan - Admin Portal PT Mekar Armada Jaya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Surat Keterangan Selesai Prakerin</h1>
            <p class="text-xs text-slate-500 mt-1">Surat muncul otomatis (draft) begitu peserta dinilai. Alurnya: lengkapi data &rarr; unduh PDF &amp; cetak &rarr; tanda tangan basah &rarr; scan &amp; unggah &rarr; terbitkan. Peserta hanya melihat surat yang sudah ditandatangani.</p>
        </div>
        <a href="{{ route('admin.penilaian.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition flex items-center gap-2 self-start">
            <i class="fa-solid fa-clipboard-check"></i> Form Penilaian
        </a>
    </div>

    <div class="flex gap-2 text-xs font-semibold">
        @foreach (['semua' => 'Semua', 'draft' => 'Draft (' . $hitung['draft'] . ')', 'terbit' => 'Terbit (' . $hitung['terbit'] . ')'] as $k => $label)
            <a href="{{ route('admin.surat-keterangan.index', ['status' => $k]) }}" class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ $status === $k ? 'bg-brand-blue text-white font-bold' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase font-extrabold text-slate-500 tracking-wider">
                    <tr>
                        <th class="p-4">Peserta</th>
                        <th class="p-4">Nilai</th>
                        <th class="p-4">No. Surat</th>
                        <th class="p-4">Penempatan</th>
                        <th class="p-4">Berkas TTD</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($surat as $s)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="p-4">
                                <span class="font-bold text-slate-900 block">{{ $s->dataMagang->nama }}</span>
                                <span class="text-[11px] text-slate-400">{{ $s->dataMagang->asal_sekolah }}</span>
                            </td>
                            <td class="p-4">
                                <span class="text-base font-extrabold text-slate-900">{{ number_format((float) $s->nilai_akhir, 2, ',', '.') }}</span>
                                <span class="block text-[11px] text-slate-400">{{ $s->predikat }} &middot; {{ $s->jumlah_penilaian }} penilaian</span>
                            </td>
                            <td class="p-4">{{ $s->nomor_surat ? $s->nomorLengkap() : '-' }}</td>
                            <td class="p-4">{{ $s->penempatan ?: '-' }}</td>
                            <td class="p-4">
                                @if ($s->sudahDiunggah())
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">Sudah diunggah</span>
                                    <span class="block text-[11px] text-slate-400 mt-1">{{ $s->file_ttd_diunggah_pada?->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500 whitespace-nowrap">Belum ada</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap {{ $s->terbit() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $s->terbit() ? 'Terbit' : 'Draft' }}</span>
                            </td>
                            <td class="p-4 align-middle">
                                @php
                                    $ikon = 'h-8 w-8 inline-flex items-center justify-center text-slate-500 hover:bg-slate-100 hover:text-brand-blue transition';
                                @endphp
                                <div class="flex flex-col items-end gap-2">
                                    {{-- Langkah berikutnya (satu tombol utama sesuai kondisi surat) --}}
                                    @if (! $s->sudahDiunggah())
                                        <button type="button" onclick="bukaUnggah({{ $s->id }})" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition whitespace-nowrap">
                                            <i class="fa-solid fa-upload"></i> Unggah TTD
                                        </button>
                                    @elseif (! $s->terbit())
                                        <form method="POST" action="{{ route('admin.surat-keterangan.terbitkan', $s) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition whitespace-nowrap">
                                                <i class="fa-solid fa-paper-plane"></i> Terbitkan
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.surat-keterangan.tarik', $s) }}" onsubmit="return confirm('Tarik surat ini? Peserta tidak bisa melihatnya lagi sampai diterbitkan ulang.')">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition whitespace-nowrap">
                                                <i class="fa-solid fa-rotate-left"></i> Tarik
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Alat bantu: ikon saja, keterangan muncul saat kursor diarahkan --}}
                                    <div class="inline-flex items-center rounded-xl border border-slate-200 bg-white divide-x divide-slate-200 overflow-hidden">
                                        <button type="button" onclick="bukaForm({{ $s->id }})" class="{{ $ikon }}" title="Edit data surat" aria-label="Edit data surat"><i class="fa-solid fa-pen-to-square"></i></button>
                                        @if ($s->lengkap())
                                            <a href="{{ route('admin.surat-keterangan.pdf', $s) }}" target="_blank" class="{{ $ikon }}" title="Pratinjau PDF" aria-label="Pratinjau PDF"><i class="fa-solid fa-eye"></i></a>
                                            <a href="{{ route('admin.surat-keterangan.pdf', [$s, 'unduh' => 1]) }}" class="{{ $ikon }}" title="Unduh PDF untuk dicetak &amp; ditandatangani" aria-label="Unduh PDF untuk dicetak"><i class="fa-solid fa-print"></i></a>
                                        @endif
                                        @if ($s->sudahDiunggah())
                                            <a href="{{ route('admin.surat-keterangan.berkas', $s) }}" target="_blank" class="{{ $ikon }}" title="Lihat berkas bertanda tangan" aria-label="Lihat berkas bertanda tangan"><i class="fa-solid fa-file-signature"></i></a>
                                            <button type="button" onclick="bukaUnggah({{ $s->id }})" class="{{ $ikon }}" title="Ganti berkas bertanda tangan" aria-label="Ganti berkas bertanda tangan"><i class="fa-solid fa-upload"></i></button>
                                        @endif
                                        <form method="POST" action="{{ route('admin.surat-keterangan.sinkron', $s) }}" class="inline-flex" onsubmit="return confirm('Ambil ulang nilai dari data penilaian terbaru?')">
                                            @csrf
                                            <button type="submit" class="{{ $ikon }}" title="Perbarui nilai dari penilaian" aria-label="Perbarui nilai dari penilaian"><i class="fa-solid fa-rotate"></i></button>
                                        </form>
                                        @if ($s->sudahDiunggah())
                                            <form method="POST" action="{{ route('admin.surat-keterangan.hapus-unggahan', $s) }}" class="inline-flex" onsubmit="return confirm('Hapus berkas bertanda tangan ini? Surat juga kembali menjadi draft.')">
                                                @csrf
                                                <button type="submit" class="h-8 w-8 inline-flex items-center justify-center text-rose-500 hover:bg-rose-50 hover:text-rose-700 transition" title="Hapus berkas bertanda tangan" aria-label="Hapus berkas bertanda tangan"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-slate-500">Belum ada surat. Surat dibuat otomatis setelah ada penilaian yang masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $surat->links() }}
</div>
@endsection

@push('modals')
<div id="formModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">
        <div class="p-6 bg-slate-900 text-white flex items-start justify-between">
            <div>
                <h3 class="text-lg font-bold">Data Surat Keterangan</h3>
                <p id="fNama" class="text-xs text-slate-300"></p>
            </div>
            <button type="button" onclick="tutupForm()" class="text-slate-400 hover:text-white p-1"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form id="suratForm" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
            @csrf
            <div class="p-6 space-y-4 overflow-y-auto text-xs">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Surat <span class="text-rose-500">*</span></label>
                        <input type="text" name="nomor_surat" id="fNomor" required maxlength="30" placeholder="045" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        <p class="text-[11px] text-slate-400 mt-1">Bagian depan saja. Sisanya (/HCD/MAJ/PRAKERIN/bulan/tahun) otomatis.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Surat <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_surat" id="fTanggal" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Penempatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="penempatan" id="fPenempatan" required maxlength="150" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" name="tgl_mulai" id="fMulai" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Selesai <span class="text-rose-500">*</span></label>
                        <input type="date" name="tgl_selesai" id="fSelesai" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    </div>
                </div>
            </div>
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end space-x-3">
                <button type="button" onclick="tutupForm()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200 transition">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue flex items-center gap-1 shadow-sm"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<div id="unggahModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="p-6 bg-slate-900 text-white flex items-start justify-between">
            <div>
                <h3 class="text-lg font-bold">Unggah Surat Bertanda Tangan</h3>
                <p id="uNama" class="text-xs text-slate-300"></p>
            </div>
            <button type="button" onclick="tutupUnggah()" class="text-slate-400 hover:text-white p-1"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <form id="unggahForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="p-6 space-y-3 text-xs">
                <p class="text-slate-600">Pilih hasil scan surat yang sudah ditandatangani basah. Format PDF, maksimal 5 MB.</p>
                <input type="file" name="file_surat" accept="application/pdf,.pdf" required class="block w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold">
                <p id="uPeringatan" class="hidden text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2">Sudah ada berkas sebelumnya. Berkas lama akan diganti.</p>
            </div>
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end space-x-3">
                <button type="button" onclick="tutupUnggah()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200 transition">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue flex items-center gap-1 shadow-sm"><i class="fa-solid fa-upload"></i> Unggah</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
    const daftarSurat = @json($rows);
    const el = (id) => document.getElementById(id);

    function bukaForm(id) {
        const d = daftarSurat.find(x => x.id === id);
        if (!d) return;
        el('suratForm').action = d.url;
        el('fNama').textContent = d.nama;
        el('fNomor').value = d.nomor_surat;
        el('fTanggal').value = d.tanggal_surat;
        el('fPenempatan').value = d.penempatan;
        el('fMulai').value = d.tgl_mulai;
        el('fSelesai').value = d.tgl_selesai;
        el('formModal').classList.remove('hidden');
    }
    function tutupForm() { el('formModal').classList.add('hidden'); }

    function bukaUnggah(id) {
        const d = daftarSurat.find(x => x.id === id);
        if (!d) return;
        el('unggahForm').action = d.url_unggah;
        el('unggahForm').reset();
        el('uNama').textContent = d.nama;
        el('uPeringatan').classList.toggle('hidden', !d.ada_berkas);
        el('unggahModal').classList.remove('hidden');
    }
    function tutupUnggah() { el('unggahModal').classList.add('hidden'); }
</script>
@endpush

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $form->judul }} - PT Mekar Armada Jaya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
            colors: { brand: { blue: '#3b82f6', purpleBlue: '#6366f1', red: '#e11d48' } } } } }
    </script>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen">
<div class="max-w-2xl mx-auto px-4 py-8 space-y-5">

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if ($form->banner)
            <img src="{{ $form->bannerUrl() }}" alt="" class="w-full max-h-48 object-cover">
        @else
            <div class="h-2 bg-gradient-to-r from-brand-blue to-brand-purpleBlue"></div>
        @endif
        <div class="p-6">
            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">PT Mekar Armada Jaya &middot; Penilaian Prakerin</p>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-1">{{ $form->judul }}</h1>
            @if ($form->deskripsi)
                <p class="text-sm text-slate-600 mt-2 whitespace-pre-line">{{ $form->deskripsi }}</p>
            @endif
        </div>
    </div>

    @if (session('terkirim'))
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-6 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-check"></i></div>
            <h2 class="text-lg font-extrabold text-slate-900 mt-3">Penilaian terkirim</h2>
            <p class="text-sm text-slate-600 mt-1">Terima kasih. Penilaian untuk <strong>{{ session('terkirim') }}</strong> sudah tersimpan.</p>
            @if (session('skor'))
                <div class="mt-4 inline-block px-5 py-3 rounded-xl bg-emerald-50 border border-emerald-200">
                    <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wide">Nilai yang Anda berikan</p>
                    <p class="text-2xl font-extrabold text-slate-900">{{ rtrim(rtrim(number_format(session('skor')['total'], 2, ',', '.'), '0'), ',') }} <span class="text-base text-slate-400">/ {{ session('skor')['maks'] }}</span></p>
                    <p class="text-sm font-bold text-emerald-700">{{ session('skor')['predikat'] }}</p>
                </div>
            @endif
            @if ($form->dibuka() && $peserta->isNotEmpty())
                <a href="{{ route('penilaian.isi', $form->kode) }}" class="inline-block mt-4 px-4 py-2 rounded-xl bg-slate-900 hover:bg-brand-blue text-white text-xs font-bold transition">Nilai peserta lain</a>
            @endif
        </div>
    @elseif (! $form->dibuka())
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-2xl"><i class="fa-solid fa-lock"></i></div>
            <h2 class="text-lg font-extrabold text-slate-900 mt-3">Form sudah ditutup</h2>
            <p class="text-sm text-slate-600 mt-1">Hubungi HRD PT Mekar Armada Jaya bila Anda masih perlu mengisi penilaian.</p>
        </div>
    @elseif ($peserta->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-2xl"><i class="fa-solid fa-user-check"></i></div>
            <h2 class="text-lg font-extrabold text-slate-900 mt-3">Tidak ada peserta yang perlu dinilai</h2>
            <p class="text-sm text-slate-600 mt-1">Semua peserta pada form ini sudah dinilai.</p>
        </div>
    @else
        @if ($errors->any())
            <div class="p-4 rounded-xl text-xs bg-rose-50 text-rose-800 border border-rose-200">
                <strong>Mohon periksa kembali:</strong>
                <ul class="list-disc ml-4 mt-1 space-y-0.5">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('penilaian.kirim', $form->kode) }}" class="space-y-5" onsubmit="return confirm('Kirim penilaian? Setelah dikirim, penilaian tidak bisa diubah sendiri.')">
            @csrf

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4 text-sm">
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Peserta yang dinilai <span class="text-rose-500">*</span></label>
                    <select name="data_magang_id" required class="w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        <option value="">- Pilih peserta -</option>
                        @foreach ($peserta as $p)
                            <option value="{{ $p->id }}" @selected((string) old('data_magang_id') === (string) $p->id)>{{ $p->nama }} &mdash; {{ $p->asal_sekolah }}{{ $p->jurusan ? ' (' . $p->jurusan . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">Nama penilai <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_penilai" required maxlength="150" value="{{ old('nama_penilai') }}" class="w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">Jabatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="jabatan_penilai" required maxlength="150" value="{{ old('jabatan_penilai') }}" class="w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 text-sm">
                <h2 class="font-extrabold text-slate-900 uppercase">{{ $form->bagian }}</h2>
                <p class="text-xs text-slate-500 mt-1 mb-2">Pilih angka 1 sampai {{ $form->skala_maks }}: {{ $form->label_min }} (1) sampai {{ $form->label_maks }} ({{ $form->skala_maks }}).</p>

                <div class="divide-y divide-slate-200">
                    @foreach ($form->kriteria as $k)
                        <div class="py-4">
                            <p class="font-bold text-slate-800">{{ $k->nama }} @if ($k->wajib) <span class="text-rose-500">*</span> @endif</p>
                            @if ($k->keterangan) <p class="text-xs text-slate-500 mt-0.5">{{ $k->keterangan }}</p> @endif

                            @if ($k->skala())
                                <div class="mt-3 flex items-center gap-3">
                                    <span class="text-[10px] font-extrabold text-slate-500 uppercase w-16 text-right leading-tight">{{ $form->label_min }}</span>
                                    <div class="flex gap-2 flex-wrap">
                                        @for ($n = 1; $n <= $form->skala_maks; $n++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="nilai[{{ $k->id }}]" value="{{ $n }}" class="peer sr-only" @checked((string) old("nilai.{$k->id}") === (string) $n) @required($k->wajib && $n === 1)>
                                                <span class="block w-10 h-10 rounded-full border-2 border-slate-300 text-center leading-9 font-bold text-slate-600 peer-checked:bg-brand-blue peer-checked:border-brand-blue peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-blue/40 hover:border-brand-blue transition">{{ $n }}</span>
                                            </label>
                                        @endfor
                                    </div>
                                    <span class="text-[10px] font-extrabold text-slate-500 uppercase w-16 leading-tight">{{ $form->label_maks }}</span>
                                </div>
                            @else
                                <textarea name="teks[{{ $k->id }}]" rows="2" maxlength="1000" @required($k->wajib)
                                          class="mt-3 w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">{{ old("teks.{$k->id}") }}</textarea>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-xs text-slate-600">
                <p class="font-bold text-slate-800 mb-1">Keterangan predikat (total skor)</p>
                <ul class="space-y-0.5">
                    @foreach ($form->legenda() as $l)
                        <li>{{ $l['label'] }}{{ $l['kode'] ? " ({$l['kode']})" : '' }}: <strong>{{ $l['rentang'] }}</strong></li>
                    @endforeach
                </ul>
            </div>

            <div class="sticky bottom-3 z-10 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 shadow-lg px-5 py-3 flex items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wide">Nilai yang Anda berikan</p>
                    <p class="text-lg font-extrabold text-slate-900"><span id="skorTotal">0</span> <span class="text-slate-400 text-sm">/ <span id="skorMaks">{{ $form->maksTotal() }}</span></span>
                        <span id="skorPredikat" class="ml-2 px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-500">belum diisi</span></p>
                    <p class="text-[11px] text-slate-400"><span id="skorTerjawab">0</span> dari {{ $form->kriteria->filter->skala()->count() }} pertanyaan skala terjawab</p>
                </div>
                <button type="submit" class="px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-brand-blue to-brand-purpleBlue shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i> Kirim Penilaian
                </button>
            </div>
        </form>
    @endif

    <p class="text-center text-[11px] text-slate-400">PT Mekar Armada Jaya &middot; Portal Prakerin</p>
</div>

@if ($form->dibuka() && $peserta->isNotEmpty() && ! session('terkirim'))
<script>
    // Skor langsung: jumlah semua jawaban skala + predikatnya, diperbarui setiap kali penilai memilih angka.
    const aturan = @json($form->legenda());          // urut dari batas tertinggi
    const jmlSkala = {{ $form->kriteria->filter->skala()->count() }};
    function hitungSkor() {
        let total = 0, terjawab = 0;
        document.querySelectorAll('input[type=radio]:checked').forEach(r => { total += parseInt(r.value) || 0; terjawab++; });
        document.getElementById('skorTotal').textContent = total;
        document.getElementById('skorTerjawab').textContent = terjawab;
        const el = document.getElementById('skorPredikat');
        if (!terjawab) { el.textContent = 'belum diisi'; el.className = 'ml-2 px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-500'; return; }
        const a = aturan.find(x => total >= x.min) || aturan[aturan.length - 1];
        el.textContent = a.label + (a.kode ? ` (${a.kode})` : '') + (terjawab < jmlSkala ? ' (sementara)' : '');
        el.className = 'ml-2 px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-brand-blue';
    }
    document.querySelectorAll('input[type=radio]').forEach(r => r.addEventListener('change', hitungSkor));
    hitungSkor();
</script>
@endif
</body>
</html>

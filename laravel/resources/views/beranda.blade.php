@extends('layouts.public')

@section('content')
@if (session('lamaran_berhasil'))
    <div id="toastSukses" class="fixed top-24 right-4 z-[60] max-w-sm w-[calc(100%-2rem)] bg-white border border-emerald-200 shadow-xl rounded-2xl p-4 flex items-start space-x-3">
        <div class="w-9 h-9 shrink-0 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div class="text-xs text-slate-600 leading-relaxed flex-1">
            <p class="font-bold text-slate-900 text-sm">Lamaran berhasil dikirim!</p>
            Posisi <strong>{{ session('lamaran_berhasil.posisi') }}</strong>.<br>
            {{-- Kode lamaran Anda: <strong class="text-brand-blue">{{ session('lamaran_berhasil.kode') }}</strong><br> --}}
            Periode: <strong>{{ session('lamaran_berhasil.mulai') }} s/d {{ session('lamaran_berhasil.selesai') }}</strong>.<br>
            Cek Dashboard Anda untuk melihat update lamaran.
            Surat Keterangan Ijin Prakerin dapat diunduh di Dashboard Peserta setelah lamaran disetujui oleh Admin PT Mekar Armada Jaya.
        </div>
        <button onclick="document.getElementById('toastSukses').remove()" class="text-slate-400 hover:text-slate-600">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
@endif

@if (session('info'))
    <div id="toastInfo" class="fixed top-24 right-4 z-[60] max-w-sm w-[calc(100%-2rem)] bg-white border border-amber-200 shadow-xl rounded-2xl p-4 flex items-start space-x-3">
        <div class="w-9 h-9 shrink-0 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center">
            <i class="fa-solid fa-circle-info"></i>
        </div>
        <div class="text-xs text-slate-600 leading-relaxed flex-1">{{ session('info') }}</div>
        <button onclick="document.getElementById('toastInfo').remove()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
    </div>
@endif

    @php
        $situs      = \App\Models\PengaturanSitus::semua();
        $bannerUrl  = \App\Models\PengaturanSitus::urlGambar($situs['banner.gambar']);
        $tentangUrl = \App\Models\PengaturanSitus::urlGambar($situs['tentang.foto']);
        $galeri     = collect();
        try { $galeri = \App\Models\GaleriMagang::terurut()->get(); } catch (\Throwable $e) { /* tabel belum dimigrasi */ }
    @endphp

    <!-- BANNER (diatur dari Admin > Pengaturan) -->
    <section id="beranda" class="relative pt-16 pb-20 md:pt-24 md:pb-28 overflow-hidden bg-gradient-to-b from-slate-50 via-blue-50/30 to-slate-50"
             @if ($bannerUrl) style="background-image: url('{{ $bannerUrl }}'); background-size: cover; background-position: center;" @endif>
        @if ($bannerUrl)
            <div class="absolute inset-0 bg-gradient-to-b from-white/85 via-white/75 to-white/90"></div>
        @endif
        <div class="max-w-5xl mx-auto px-4 text-center relative z-10">
            <!-- Pill Badge -->
            <div class="inline-flex items-center space-x-2 bg-white px-4 py-1.5 rounded-full shadow-sm border border-slate-200 mb-8">
                <span class="w-2.5 h-2.5 rounded-full bg-brand-blue animate-pulse"></span>
                <span class="text-xs font-bold text-brand-blue uppercase tracking-wider">{{ $situs['banner.badge'] }}</span>
            </div>

            <!-- Main Heading -->
            <h1 class="text-3xl sm:text-5xl md:text-6xl font-extrabold text-slate-900 tracking-tight leading-tight mb-4">
                {{ $situs['banner.judul_awal'] }}
                @if (filled($situs['banner.judul_biru']) || filled($situs['banner.judul_merah']))
                    <br>
                    @if (filled($situs['banner.judul_biru']))<span class="text-brand-blue">{{ $situs['banner.judul_biru'] }}</span>@endif
                    @if (filled($situs['banner.judul_merah']))<span class="text-brand-red">{{ $situs['banner.judul_merah'] }}</span>@endif
                @endif
            </h1>

            @if (filled($situs['banner.subjudul']))
                <p class="text-base sm:text-lg text-slate-600 max-w-2xl mx-auto mb-10 font-medium">{{ $situs['banner.subjudul'] }}</p>
            @endif

            <div class="flex justify-center">
                <a href="#lowongan" class="inline-flex items-center space-x-2 bg-brand-blue hover:bg-brand-darkBlue text-white font-semibold px-7 py-3.5 rounded-xl shadow-lg shadow-blue-500/25 transition transform hover:-translate-y-0.5">
                    <span>{{ $situs['banner.tombol'] }}</span>
                    <i class="fa-solid fa-arrow-down text-sm"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- TENTANG PERUSAHAAN (diatur dari Admin > Pengaturan) -->
    <section id="profil" class="py-20 bg-white border-t border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-6">
                    @if ($tentangUrl)
                        <img src="{{ $tentangUrl }}" alt="{{ $situs['tentang.judul'] }}" loading="lazy" class="w-full h-80 sm:h-96 object-cover rounded-2xl shadow-md border border-slate-200">
                    @else
                        <div class="relative rounded-2xl bg-slate-200 h-80 sm:h-96 flex flex-col items-center justify-center border-2 border-dashed border-slate-300 p-6 text-center text-slate-500 shadow-inner">
                            <i class="fa-solid fa-building-user text-4xl text-slate-400 mb-3"></i>
                            <span class="font-semibold text-slate-600">Foto Gedung Perusahaan</span>
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-6 space-y-4">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ $situs['tentang.label'] }}</span>
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight">{{ $situs['tentang.judul'] }}</h2>
                    @foreach (\App\Models\PengaturanSitus::paragraf($situs['tentang.deskripsi']) as $para)
                        <p class="text-slate-600 leading-relaxed text-sm sm:text-base">{!! nl2br(e($para)) !!}</p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- PERSYARATAN UMUM (diatur dari Admin > Pengaturan; sama dengan popup saat melamar) -->
    <section id="persyaratan" class="py-16 bg-slate-50 border-y border-slate-200">
        <div class="max-w-4xl mx-auto px-4">
            <h2 class="text-2xl sm:text-3xl font-black text-center text-brand-red tracking-tight mb-10 uppercase">
                {{ $situs['persyaratan.judul'] }}
            </h2>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-4">
                <ol class="space-y-4 text-slate-700 font-medium text-base sm:text-lg">
                    @foreach ($situs['persyaratan.butir'] as $butir)
                        <li class="flex items-start space-x-3">
                            <span class="font-bold text-brand-red">{{ $loop->iteration }}.</span>
                            <span>{{ $butir }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <!-- DAFTAR LOWONGAN AKTIF (Gambar 3 - Disesuaikan) -->
    <section id="lowongan" class="py-20 bg-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Section Header & Filter -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                <div class="flex items-center space-x-3">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Daftar Lowongan Aktif</h2>
                    <span id="jobCountBadge" class="bg-blue-100 text-brand-blue text-xs font-bold px-3 py-1 rounded-full">12 Posisi</span>
                </div>

                <!-- Filter Controls -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <!-- Search Input -->
                    <div class="relative min-w-[260px]">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text" id="searchInput" onkeyup="filterJobs()" placeholder="Cari posisi prakerin atau jurusan..." class="w-full pl-10 pr-4 py-2 bg-white border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue shadow-sm">
                    </div>

                    <!-- Category Pills -->
                    <div class="flex bg-slate-200 p-1 rounded-xl text-xs font-semibold">
                        <button onclick="setCategory('semua')" id="cat-semua" class="px-4 py-2 rounded-lg bg-slate-900 text-white shadow-sm transition">Semua</button>
                        <button onclick="setCategory('smk')" id="cat-smk" class="px-4 py-2 rounded-lg text-slate-600 hover:text-slate-900 transition">SMK</button>
                        <button onclick="setCategory('mahasiswa')" id="cat-mahasiswa" class="px-4 py-2 rounded-lg text-slate-600 hover:text-slate-900 transition">Mahasiswa (D3/S1)</button>
                    </div>
                </div>
            </div>

            <!-- Job Cards Grid -->
            <div id="jobGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Rendered dynamically by JS -->
            </div>
        </div>
    </section>

    <!-- GALERI MAGANG (diatur dari Admin > Pengaturan) -->
    @php
        $items = collect($galeri ?? [])->values();
        $jumlahAsli = $items->count();

        // Jika jumlah foto 1..3 (kurang dari 4), slot ke-4 diisi dari foto pertama
        if ($jumlahAsli > 0 && $jumlahAsli < 4) {
            while ($items->count() < 4) {
                $items = $items->push($items->first());
            }
        }

        // Slider aktif hanya jika jumlah foto asli > 4
        $sliderAktif = $jumlahAsli > 4;
    @endphp

    <section id="galeri" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4 mb-10">
                <div>
                    <span class="text-xs font-bold text-brand-blue uppercase tracking-widest">{{ $situs['galeri.label'] }}</span>
                    <h2 class="text-3xl font-extrabold text-slate-900 mt-1">{{ $situs['galeri.judul'] }}</h2>
                </div>

                @if ($sliderAktif)
                    <div class="flex items-center gap-2" aria-label="Kontrol slider galeri">
                        <button type="button" id="galeri-prev"
                                class="w-9 h-9 rounded-full border border-slate-200 bg-white text-slate-700 hover:border-brand-blue hover:text-brand-blue flex items-center justify-center transition"
                                aria-label="Foto sebelumnya">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" id="galeri-next"
                                class="w-9 h-9 rounded-full border border-slate-200 bg-white text-slate-700 hover:border-brand-blue hover:text-brand-blue flex items-center justify-center transition"
                                aria-label="Foto berikutnya">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                @endif
            </div>

            @if ($items->isEmpty())
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                    @foreach (range(1, 4) as $n)
                        <div class="bg-slate-200 rounded-2xl h-40 sm:h-56 flex items-center justify-center text-slate-500 font-medium border border-slate-300">
                            Foto Kegiatan {{ $n }}
                        </div>
                    @endforeach
                </div>
            @else
                <div id="galeri-viewport" data-slider="{{ $sliderAktif ? '1' : '0' }}" class="overflow-hidden">
                    <div id="galeri-track" class="flex gap-4 sm:gap-6 transition-transform duration-700 ease-in-out">
                        @foreach ($items as $foto)
                            <div class="galeri-slide shrink-0 w-[calc(50%-0.5rem)] lg:w-[calc(25%-1.125rem)]">
                                <button type="button" data-src="{{ $foto->url() }}" data-cap="{{ $foto->keterangan }}"
                                        class="galeri-item group relative block w-full h-40 sm:h-56 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-blue">
                                    <img src="{{ $foto->url() }}" alt="{{ $foto->keterangan ?: 'Foto kegiatan magang' }}" loading="lazy" class="w-full h-full object-cover transition duration-300 group-hover:scale-105">
                                    @if ($foto->keterangan)
                                        <span class="absolute inset-x-0 bottom-0 px-3 py-2 text-left text-xs font-semibold text-white bg-gradient-to-t from-slate-900/80 to-transparent">{{ $foto->keterangan }}</span>
                                    @endif
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Tampilan foto besar --}}
        <div id="lightboxGaleri" class="fixed inset-0 z-[80] hidden bg-slate-900/90 flex-col items-center justify-center p-4" role="dialog" aria-modal="true">
            <img id="lightboxImg" src="" alt="" class="max-h-[82vh] max-w-full rounded-xl shadow-2xl">
            <p id="lightboxCap" class="mt-3 text-sm font-medium text-white text-center"></p>
            <button type="button" id="lightboxTutup" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <script>
            (function () {
                const section = document.getElementById('galeri');
                const box = document.getElementById('lightboxGaleri');
                const img = document.getElementById('lightboxImg');
                const cap = document.getElementById('lightboxCap');

                // 1. Lightbox menggunakan event delegation (tetap jalan meski slide dikloning)
                const tutup = () => {
                    box.classList.add('hidden');
                    box.classList.remove('flex');
                    img.src = '';
                };

                section.addEventListener('click', (e) => {
                    const item = e.target.closest('.galeri-item');
                    if (!item) return;
                    img.src = item.dataset.src;
                    cap.textContent = item.dataset.cap || '';
                    box.classList.remove('hidden');
                    box.classList.add('flex');
                });

                box.addEventListener('click', (e) => { if (e.target !== img) tutup(); });
                document.getElementById('lightboxTutup').addEventListener('click', tutup);
                document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutup(); });

                // 2. Logika Slider (aktif hanya jika foto > 4)
                const viewport = document.getElementById('galeri-viewport');
                const track = document.getElementById('galeri-track');
                if (!viewport || !track || viewport.dataset.slider !== '1') return;

                const originalSlides = Array.from(track.children);
                const totalAsli = originalSlides.length;

                // Kloning 4 slide pertama ke akhir agar putaran tak terbatas (infinite loop) mulus
                originalSlides.slice(0, 4).forEach((slide) => {
                    const clone = slide.cloneNode(true);
                    clone.setAttribute('aria-hidden', 'true');
                    track.appendChild(clone);
                });

                let index = 0;
                let timer = null;
                let isTransitioning = false;

                const getStepPx = () => {
                    const firstSlide = track.children[0];
                    if (!firstSlide) return 0;
                    const styles = window.getComputedStyle(track);
                    const gap = parseFloat(styles.columnGap || styles.gap || '0') || 0;
                    return firstSlide.getBoundingClientRect().width + gap;
                };

                const moveTo = (targetIndex, withTransition = true) => {
                    track.style.transition = withTransition ? 'transform 700ms ease-in-out' : 'none';
                    track.style.transform = `translateX(-${targetIndex * getStepPx()}px)`;
                };

                const next = () => {
                    if (isTransitioning) return;
                    isTransitioning = true;
                    index++;
                    moveTo(index, true);
                };

                const prev = () => {
                    if (isTransitioning) return;
                    if (index === 0) {
                        index = totalAsli;
                        moveTo(index, false);
                        track.offsetHeight; // paksa reflow sebelum animasi mundur
                    }
                    isTransitioning = true;
                    index--;
                    moveTo(index, true);
                };

                track.addEventListener('transitionend', () => {
                    isTransitioning = false;
                    if (index >= totalAsli) {
                        index = 0;
                        moveTo(index, false);
                    }
                });

                const startAuto = () => {
                    stopAuto();
                    timer = setInterval(next, 3500);
                };

                const stopAuto = () => {
                    if (timer) clearInterval(timer);
                };

                document.getElementById('galeri-next')?.addEventListener('click', () => { next(); startAuto(); });
                document.getElementById('galeri-prev')?.addEventListener('click', () => { prev(); startAuto(); });

                viewport.addEventListener('mouseenter', stopAuto);
                viewport.addEventListener('mouseleave', startAuto);
                window.addEventListener('resize', () => moveTo(index, false));

                startAuto();
            })();
        </script>
    </section>

@endsection

@push('modals')
    <!-- MODAL DETAIL & LAMAR (WITH DAILY OCCUPANCY DATE CHECK) -->
    <div id="applyModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl shadow-2xl max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in duration-200">
            <!-- Modal Header -->
            <div class="p-6 bg-slate-50 border-b border-slate-200 flex items-start justify-between">
                <div>
                    <span id="modalCategory" class="inline-block px-2.5 py-0.5 rounded text-[11px] font-extrabold uppercase mb-1"></span>
                    <h3 id="modalTitle" class="text-xl font-bold text-slate-900"></h3>
                </div>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 p-1">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form id="lamarForm" method="POST" action="#" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="lowongan_id" id="lowonganId" value="{{ old('lowongan_id') }}">

            <!-- Modal Body -->
            <div class="p-6 space-y-6 overflow-y-auto custom-scrollbar">
                <!-- Info Kuota & Jurusan -->
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kapasitas Maksimal</span>
                        <span id="modalMaxQuota" class="text-base font-extrabold text-slate-800"></span>
                    </div>
                    <div>
                        <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kualifikasi Jurusan</span>
                        <span id="modalMajor" class="text-xs font-semibold text-slate-700"></span>
                    </div>
                </div>

                <!-- Info Slot Terisi / Ter-booked saat ini -->
                <div>
                    <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Riwayat Slot Periode Terisi:</h4>
                    <div id="bookedPeriodsList" class="space-y-2 text-xs">
                        <!-- Filled dynamically -->
                    </div>
                </div>

                <!-- Date Selection Form -->
                <div class="border-t border-slate-200 pt-5 space-y-4">
                    <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-regular fa-calendar-check text-brand-blue"></i>
                        Pilih Periode Magang Yang Diajukan
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai (Start Date)</label>
                            <input type="date" id="startDate" name="tgl_mulai" required onchange="validateDates()" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai (End Date)</label>
                            <input type="date" id="endDate" name="tgl_selesai" required onchange="validateDates()" class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue">
                        </div>
                    </div>

                    <!-- Warning Alert Box -->
                    <div id="validationAlert" class="hidden p-3.5 rounded-xl text-xs flex items-start space-x-2.5">
                        <i id="alertIcon" class="fa-solid fa-circle-info text-base mt-0.5"></i>
                        <div id="alertMessage" class="leading-relaxed"></div>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="p-3.5 rounded-xl text-xs bg-rose-50 text-rose-800 border border-rose-200">
                        <strong>Periode belum bisa diajukan, mohon periksa:</strong>
                        <ul class="list-disc ml-4 mt-1 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end space-x-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200 transition">Batal</button>
                <button type="button" id="submitBtn" onclick="kirimLamaran()" disabled class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-300 cursor-not-allowed transition">Kirim Lamaran</button>
            </div>
            </form>
        </div>
    </div>
@endpush

@push('modals')
    @include('lamaran._persyaratan')
@endpush

@push('scripts')
    <script>
        // DATA LOWONGAN PERMANEN (1 CARD = 1 POSISI UNIK)
        const jobList = @json($jobs);
        const punyaProfil = @json($punyaProfil);

        // Sudah punya profil -> langsung popup persyaratan lalu lamaran terkirim (tanpa isi data diri lagi).
        // Belum punya profil -> lanjut ke login / form data diri (popup persyaratan muncul di form itu).
        function kirimLamaran() {
            const form = document.getElementById('lamarForm');
            if (punyaProfil) { bukaPersyaratan(form); } else { form.submit(); }
        }

        let activeCategory = 'semua';
        let selectedJob = null;

        // Render Card Function
        function renderJobs() {
            const grid = document.getElementById('jobGrid');
            const searchVal = document.getElementById('searchInput').value.toLowerCase();
            grid.innerHTML = '';

            const filtered = jobList.filter(job => {
                const matchCategory = activeCategory === 'semua' || job.category === activeCategory;
                const matchSearch = job.title.toLowerCase().includes(searchVal) || job.major.toLowerCase().includes(searchVal);
                return matchCategory && matchSearch;
            });

            document.getElementById('jobCountBadge').innerText = `${filtered.length} Posisi`;

            filtered.forEach(job => {
                const isMahasiswa = job.category === 'mahasiswa';
                const badgeBg = isMahasiswa ? 'bg-blue-100 text-brand-blue' : 'bg-amber-100 text-amber-700';

                const cardHtml = `
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <!-- Header Card -->
                            <div class="flex flex-wrap items-center justify-between gap-1.5 mb-3">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold ${badgeBg}">
                                    ${job.categoryLabel}
                                </span>
                                <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200/50">
                                    Kuota: ${job.maxQuota} Orang
                                </span>
                            </div>

                            <!-- Title -->
                            <h3 class="text-base font-bold text-slate-900 mb-1 leading-snug">${job.title}</h3>

                            <!-- Description -->
                            <p class="text-xs text-slate-600 leading-relaxed mb-4 line-clamp-3">${job.description}</p>

                            <!-- Qualification Tag -->
                            <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100 mb-4">
                                <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">JURUSAN:</span>
                                <span class="text-xs font-semibold text-slate-700">${job.major}</span>
                            </div>
                        </div>

                        <!-- Action Button -->
                        <button onclick="openModal(${job.id})" class="w-full py-2.5 bg-slate-900 hover:bg-brand-blue text-white text-xs font-bold rounded-xl transition flex items-center justify-center space-x-2">
                            <span>Detail & Lamar</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>
                `;
                grid.innerHTML += cardHtml;
            });
        }

        // Category Filter
        function setCategory(cat) {
            activeCategory = cat;
            ['semua', 'smk', 'mahasiswa'].forEach(c => {
                const btn = document.getElementById(`cat-${c}`);
                if (c === cat) {
                    btn.className = "px-4 py-2 rounded-lg bg-slate-900 text-white shadow-sm transition";
                } else {
                    btn.className = "px-4 py-2 rounded-lg text-slate-600 hover:text-slate-900 transition";
                }
            });
            renderJobs();
        }

        function filterJobs() {
            renderJobs();
        }

        // URL pilih periode (id posisi diganti saat modal dibuka)
        const pilihUrlTemplate = @json(route('lamaran.pilih', ['lowongan' => '__ID__']));

        // Modal Open
        function openModal(jobId) {
            selectedJob = jobList.find(j => j.id === jobId);
            if (!selectedJob) return;

            document.getElementById('modalTitle').innerText = selectedJob.title;
            document.getElementById('modalCategory').innerText = selectedJob.categoryLabel;
            document.getElementById('modalCategory').className = selectedJob.category === 'mahasiswa'
                ? 'inline-block px-2.5 py-0.5 rounded text-[11px] font-extrabold uppercase mb-1 bg-blue-100 text-brand-blue'
                : 'inline-block px-2.5 py-0.5 rounded text-[11px] font-extrabold uppercase mb-1 bg-amber-100 text-amber-700';

            document.getElementById('modalMaxQuota').innerText = `${selectedJob.maxQuota} Orang`;
            document.getElementById('modalMajor').innerText = selectedJob.major;
            document.getElementById('lamarForm').action = pilihUrlTemplate.replace('__ID__', selectedJob.id);
            document.getElementById('lowonganId').value = selectedJob.id;

            // Render Booked Ranges
            const bookedList = document.getElementById('bookedPeriodsList');
            bookedList.innerHTML = '';

            if (selectedJob.bookedRanges.length === 0) {
                bookedList.innerHTML = `<p class="text-emerald-600 font-medium italic"><i class="fa-solid fa-circle-check mr-1"></i> Belum ada periode yang terisi penuh. Kuota masih sangat fleksibel!</p>`;
            } else {
                selectedJob.bookedRanges.forEach((range, idx) => {
                    bookedList.innerHTML += `
                        <div class="flex items-center justify-between bg-amber-50 border border-amber-200 p-2.5 rounded-lg text-amber-900">
                            <span><i class="fa-regular fa-calendar-xmark text-amber-600 mr-1.5"></i> Terisi: <strong>${formatDateStr(range.start)}</strong> s/d <strong>${formatDateStr(range.end)}</strong></span>
                            <span class="bg-amber-200 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded">Terisi (1 Slot)</span>
                        </div>
                    `;
                });
            }

            // Reset inputs
            document.getElementById('startDate').value = '';
            document.getElementById('endDate').value = '';
            document.getElementById('validationAlert').className = 'hidden';

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.className = "px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-300 cursor-not-allowed transition";

            document.getElementById('applyModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('applyModal').classList.add('hidden');
        }

        // DAILY OCCUPANCY DATE VALIDATION ENGINE
        function validateDates() {
            const startVal = document.getElementById('startDate').value;
            const endVal = document.getElementById('endDate').value;
            const alertBox = document.getElementById('validationAlert');
            const alertMsg = document.getElementById('alertMessage');
            const alertIcon = document.getElementById('alertIcon');
            const submitBtn = document.getElementById('submitBtn');

            if (!startVal || !endVal) {
                alertBox.className = 'hidden';
                return;
            }

            const start = new Date(startVal);
            const end = new Date(endVal);

            // 1. Cek Tanggal Selesai > Tanggal Mulai
            if (end <= start) {
                alertBox.className = 'p-3.5 rounded-xl text-xs flex items-start space-x-2.5 bg-rose-50 text-rose-800 border border-rose-200';
                alertIcon.className = 'fa-solid fa-circle-xmark text-base text-rose-600 mt-0.5';
                alertMsg.innerHTML = '<strong>Tanggal Tidak Valid:</strong> Tanggal selesai harus lebih besar dari tanggal mulai.';
                disableSubmit();
                return;
            }

            // 2. Cek Durasi Minimal 3 Bulan (90 Hari)
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (diffDays < 90) {
                alertBox.className = 'p-3.5 rounded-xl text-xs flex items-start space-x-2.5 bg-amber-50 text-amber-800 border border-amber-200';
                alertIcon.className = 'fa-solid fa-triangle-exclamation text-base text-amber-600 mt-0.5';
                alertMsg.innerHTML = `<strong>Durasi Kurang:</strong> Durasi magang yang Anda pilih hanya <strong>${diffDays} hari</strong>. Persyaratan minimal prakerin adalah <strong>3 Bulan (90 hari)</strong>.`;
                disableSubmit();
                return;
            }

            // 3. Cek Bentrok Kuota Per Hari (Daily Occupancy Engine)
            let maxOccupancyFound = 0;
            let overflowStartDate = null;
            let overflowEndDate = null;

            // Iterate through each day of requested range
            let currentDate = new Date(start);
            while (currentDate <= end) {
                let countForDay = 0;

                // Count how many existing bookings cover this currentDate
                selectedJob.bookedRanges.forEach(b => {
                    const bStart = new Date(b.start);
                    const bEnd = new Date(b.end);
                    if (currentDate >= bStart && currentDate <= bEnd) {
                        countForDay++;
                    }
                });

                if (countForDay >= selectedJob.maxQuota) {
                    if (!overflowStartDate) overflowStartDate = new Date(currentDate);
                    overflowEndDate = new Date(currentDate);
                }

                if (countForDay > maxOccupancyFound) {
                    maxOccupancyFound = countForDay;
                }

                currentDate.setDate(currentDate.getDate() + 1);
            }

            // Jika pada rentang tanggal tersebut kuota harian melebihi kapasitas
            if (maxOccupancyFound >= selectedJob.maxQuota) {
                alertBox.className = 'p-3.5 rounded-xl text-xs flex items-start space-x-2.5 bg-rose-50 text-rose-800 border border-rose-200';
                alertIcon.className = 'fa-solid fa-calendar-xmark text-base text-rose-600 mt-0.5';
                alertMsg.innerHTML = `
                    <strong>PERIODE PENUH (KUOTA TERKUNCI):</strong><br>
                    Pada periode <strong>${formatDate(overflowStartDate)} s/d ${formatDate(overflowEndDate)}</strong>, kuota telah terisi penuh (<strong>${selectedJob.maxQuota}/${selectedJob.maxQuota} orang</strong>).<br>
                    <span class="text-rose-700 font-semibold mt-1 block">💡 Saran: Silakan geser tanggal mulai/selesai Anda di luar rentang tanggal penuh tersebut.</span>
                `;
                disableSubmit();
                return;
            }

            // 4. Jika Lolos Semua Validasi
            alertBox.className = 'p-3.5 rounded-xl text-xs flex items-start space-x-2.5 bg-emerald-50 text-emerald-800 border border-emerald-200';
            alertIcon.className = 'fa-solid fa-circle-check text-base text-emerald-600 mt-0.5';
            alertMsg.innerHTML = `
                <strong>PERIODE TERSEDIA!</strong><br>
                Durasi magang: <strong>${diffDays} hari (~${Math.round(diffDays/30)} Bulan)</strong>. Tanggal yang Anda pilih aman dan kuota masih tersedia.
            `;

            enableSubmit();
        }

        function disableSubmit() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.className = "px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-300 cursor-not-allowed transition";
        }

        function enableSubmit() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = false;
            btn.className = "px-5 py-2 rounded-xl text-xs font-bold text-white bg-brand-blue hover:bg-brand-darkBlue shadow-md shadow-blue-500/20 transition";
        }

        function formatDate(d) {
            if (!d) return '';
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
        }

        function formatDateStr(str) {
            return formatDate(new Date(str));
        }

        // Initialize on load
        window.onload = function() {
            renderJobs();
            @if ($errors->any() && old('lowongan_id'))
            // Validasi server gagal: buka kembali modal posisi yang sama
            openModal({{ (int) old('lowongan_id') }});
            document.getElementById('startDate').value = @json(old('tgl_mulai'));
            document.getElementById('endDate').value = @json(old('tgl_selesai'));
            validateDates();
            @endif
        };
    </script>
@endpush

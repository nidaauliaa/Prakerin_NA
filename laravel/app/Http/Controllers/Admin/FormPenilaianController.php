<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMagang;
use App\Models\FormPenilaian;
use App\Models\Penilaian;
use App\Models\SuratKeterangan;
use App\Services\SinkronSuratKeterangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Admin membuat form penilaian (seperti Google Form), membagikan linknya, dan melihat hasil isiannya. */
class FormPenilaianController extends Controller
{
    public function index()
    {
        $forms = FormPenilaian::query()
            ->with('departemen')
            ->withCount(['kriteria', 'penilaian', 'pesertaDipilih'])
            ->latest('id')
            ->get();

        return view('admin.penilaian.index', ['forms' => $forms]);
    }

    public function create()
    {
        $cfg = config('prakerin.penilaian');

        return view('admin.penilaian.form', [
            'form' => new FormPenilaian([
                'judul'      => 'FORM PENILAIAN PRAKERIN/PEMAGANGAN',
                'bagian'     => $cfg['bagian'],
                'skala_maks' => $cfg['skala_maks'],
                'label_min'  => $cfg['label_min'],
                'label_maks' => $cfg['label_maks'],
                'status'     => 'dibuka',
            ]),
            'kriteria'   => old('kriteria', $this->pertanyaanBawaan()),
            'aturan'     => old('aturan', $cfg['predikat']),
            'departemen' => DB::table('departemen')->orderBy('nama')->get(['id', 'nama']),
            'daftarPeserta' => $this->daftarPeserta(),
            'terpilih'   => array_map('intval', old('peserta_ids', [])),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $form = DB::transaction(function () use ($request, $data) {
            $form = FormPenilaian::create($this->isiForm($data) + [
                'banner'      => $request->hasFile('banner') ? $request->file('banner')->store('penilaian-banner', 'public') : null,
                'dibuat_oleh' => $this->adminId(),
            ]);

            $this->simpanKriteria($form, $data['kriteria']);
            $form->pesertaDipilih()->sync($data['peserta_ids'] ?? []);

            return $form;
        });

        return redirect()->route('admin.penilaian.index')
            ->with('sukses', "Form \"{$form->judul}\" dibuat. Salin link-nya dari daftar di bawah lalu kirim ke penilai.");
    }

    public function edit(FormPenilaian $form)
    {
        $form->load('kriteria');

        return view('admin.penilaian.form', [
            'form'       => $form,
            'kriteria'   => old('kriteria', $form->kriteria->map(fn ($k) => [
                'id' => $k->id, 'nama' => $k->nama, 'keterangan' => $k->keterangan, 'tipe' => $k->tipe, 'wajib' => $k->wajib ? 1 : 0,
            ])->all()),
            'aturan'     => old('aturan', $form->aturan()),
            'departemen' => DB::table('departemen')->orderBy('nama')->get(['id', 'nama']),
            'daftarPeserta' => $this->daftarPeserta(),
            'terpilih'   => array_map('intval', old('peserta_ids', $form->pesertaDipilih()->pluck('data_magang.id')->all())),
        ]);
    }

    public function update(Request $request, FormPenilaian $form)
    {
        $data = $this->validasi($request);

        $banner = $form->banner;
        if ($request->hasFile('banner')) {
            $baru = $request->file('banner')->store('penilaian-banner', 'public');
            $this->hapusBanner($banner);
            $banner = $baru;
        } elseif ($request->boolean('hapus_banner')) {
            $this->hapusBanner($banner);
            $banner = null;
        }

        DB::transaction(function () use ($form, $data, $banner) {
            $form->update($this->isiForm($data) + ['banner' => $banner]);
            $this->simpanKriteria($form, $data['kriteria']);
            $form->pesertaDipilih()->sync($data['peserta_ids'] ?? []);
        });

        return redirect()->route('admin.penilaian.index')
            ->with('sukses', "Form \"{$form->judul}\" diperbarui. Penilaian yang sudah masuk tidak berubah.");
    }

    public function status(FormPenilaian $form)
    {
        $form->update(['status' => $form->dibuka() ? 'ditutup' : 'dibuka']);

        return back()->with('sukses', 'Form "' . $form->judul . '" sekarang ' . ($form->dibuka() ? 'DIBUKA' : 'DITUTUP') . '.');
    }

    public function show(FormPenilaian $form)
    {
        $form->load(['departemen', 'kriteria']);

        $hasil = $form->penilaian()
            ->with(['dataMagang', 'nilai'])
            ->latest('id')
            ->get();

        return view('admin.penilaian.show', [
            'form'  => $form,
            'hasil' => $hasil,
            'sisa'  => $form->pesertaBelumDinilai()->count(),
        ]);
    }

    public function destroy(FormPenilaian $form)
    {
        $judul      = $form->judul;
        $pesertaIds = $form->penilaian()->pluck('data_magang_id')->unique();

        $this->hapusBanner($form->banner);
        $form->delete();   // kriteria, penilaian, dan nilai ikut terhapus (cascade)

        $this->sinkronUlang($pesertaIds);

        return redirect()->route('admin.penilaian.index')->with('sukses', "Form \"{$judul}\" dan seluruh isiannya dihapus.");
    }

    public function hapusHasil(Penilaian $penilaian)
    {
        $formId = $penilaian->form_penilaian_id;
        $nama   = $penilaian->dataMagang?->nama ?? 'peserta';

        $penilaian->delete();
        $this->sinkronUlang([$penilaian->data_magang_id]);

        return redirect()->route('admin.penilaian.show', $formId)->with('sukses', "Penilaian untuk {$nama} dihapus.");
    }

    /** Hitung ulang surat keterangan peserta setelah penilaiannya berkurang. */
    private function sinkronUlang(iterable $dataMagangIds): void
    {
        $sinkron = app(SinkronSuratKeterangan::class);

        foreach (DataMagang::whereIn('id', collect($dataMagangIds)->all())->get() as $dm) {
            if ($dm->penilaian()->exists()) {
                $sinkron->jalankan($dm);
            } else {
                // Tidak ada penilaian tersisa: surat draft dibuang; surat yang sudah terbit dibiarkan.
                SuratKeterangan::where('data_magang_id', $dm->id)->where('status', 'draft')->delete();
            }
        }
    }

    /** Pertanyaan bawaan: lembar penilaian prakerin (10 pertanyaan skala + 2 isian teks). */
    private function pertanyaanBawaan(): array
    {
        $s = fn (string $nama) => ['id' => null, 'nama' => $nama, 'keterangan' => '', 'tipe' => 'skala', 'wajib' => 1];

        return [
            $s('1. Tingkat kehadiran absensi ≥ 97%'),
            $s('2. Bersikap Jujur/Sopan/Bertanggungjawab'),
            $s('3. Kepatuhan Aturan dan tatatertib ditempat kerja'),
            $s('4. Memiliki Semangat/Inisiatif/Motivasi & Bekerjasama'),
            $s('5. Mempersiapkan Kebutuhan Alat & Bahan yang akan digunakan'),
            ['id' => null, 'nama' => '6. Kemampuan Teknis / non teknis yang dikuasai peserta prakerin.',
                'keterangan' => '(sebutkan minimal 1. Contoh : Pengelasan, Gerinda, MS. Office, Administrasi dll.)', 'tipe' => 'teks', 'wajib' => 1],
            $s('Kemampuan Teknis / non teknis tersebut sesuai dengan jurusan & posisi prakerin.'),
            $s('7. Mampu Membaca Gambar Teknik / Diagram Wiring / Rambu rambu K3'),
            $s('8. Melakukan 5R sebelum & sesudah kerja / praktek'),
            $s('9. Memiliki Pengetahuan Umum yang berguna untuk Menyelesaikan Tugas'),
            $s('10. Memiliki Pengetahuan Teknis terhadap pekerjaan'),
            ['id' => null, 'nama' => 'Komentar / Kritik / Saran / catatan khusus terhadap siswa Prakerin / Magang',
                'keterangan' => '', 'tipe' => 'teks', 'wajib' => 1],
        ];
    }

    /** Semua peserta untuk daftar centang di form: aktif dulu, lalu urut nama. */
    private function daftarPeserta()
    {
        return DataMagang::query()
            ->with('departemen:id,nama')
            ->orderByRaw("status_magang = 'ACTIVE' desc")
            ->orderBy('nama')
            ->get(['id', 'nama', 'asal_sekolah', 'jurusan', 'departemen_id', 'status_magang']);
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'judul'                 => ['required', 'string', 'max:150'],
            'deskripsi'             => ['nullable', 'string', 'max:1000'],
            'banner'                => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_banner'          => ['nullable', 'boolean'],
            'bagian'                => ['required', 'string', 'max:150'],
            'skala_maks'            => ['required', 'integer', 'between:2,10'],
            'label_min'             => ['required', 'string', 'max:50'],
            'label_maks'            => ['required', 'string', 'max:50'],
            'departemen_id'         => ['nullable', 'integer', 'exists:departemen,id'],
            'peserta_ids'           => ['nullable', 'array'],
            'peserta_ids.*'         => ['integer', 'exists:data_magang,id'],
            'status'                => ['required', 'in:dibuka,ditutup'],
            'kriteria'              => ['required', 'array', 'min:1', 'max:40'],
            'kriteria.*.id'         => ['nullable', 'integer'],
            'kriteria.*.nama'       => ['required', 'string', 'max:255'],
            'kriteria.*.keterangan' => ['nullable', 'string', 'max:255'],
            'kriteria.*.tipe'       => ['required', 'in:skala,teks'],
            'kriteria.*.wajib'      => ['nullable', 'boolean'],
            'aturan'                => ['required', 'array', 'min:2', 'max:8'],
            'aturan.*.label'        => ['required', 'string', 'max:40'],
            'aturan.*.kode'         => ['nullable', 'string', 'max:5'],
            'aturan.*.min'          => ['required', 'integer', 'min:0', 'max:1000'],
        ], [
            'judul.required'               => 'Judul form wajib diisi.',
            'banner.image'                 => 'Banner harus berupa gambar (JPG, PNG, atau WEBP).',
            'banner.max'                   => 'Ukuran banner maksimal 2 MB.',
            'bagian.required'              => 'Judul bagian pertanyaan wajib diisi.',
            'label_min.required'           => 'Tulisan sisi kiri skala wajib diisi.',
            'label_maks.required'          => 'Tulisan sisi kanan skala wajib diisi.',
            'kriteria.required'            => 'Tambahkan minimal satu pertanyaan.',
            'kriteria.*.nama.required'     => 'Teks pertanyaan tidak boleh kosong.',
            'aturan.min'                   => 'Isi minimal dua predikat.',
            'aturan.*.label.required'      => 'Nama predikat tidak boleh kosong.',
            'aturan.*.min.required'        => 'Batas bawah total setiap predikat wajib diisi.',
        ]);

        if (! collect($data['kriteria'])->contains('tipe', 'skala')) {
            $this->gagal('kriteria', 'Minimal harus ada satu pertanyaan bertipe skala supaya nilai bisa dihitung.');
        }

        $min = collect($data['aturan'])->pluck('min')->map(fn ($m) => (int) $m);
        if ($min->unique()->count() !== $min->count()) {
            $this->gagal('aturan', 'Batas bawah setiap predikat harus berbeda.');
        }
        if ($min->min() !== 0) {
            $this->gagal('aturan', 'Predikat terendah harus berbatas bawah 0 supaya semua total nilai punya predikat.');
        }

        return $data;
    }

    private function gagal(string $kolom, string $pesan): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages([$kolom => $pesan]);
    }

    /** Kolom form yang sama untuk buat & ubah (banner ditangani terpisah). */
    private function isiForm(array $data): array
    {
        $aturan = collect($data['aturan'])
            ->map(fn ($a) => ['min' => (int) $a['min'], 'label' => trim($a['label']), 'kode' => strtoupper(trim($a['kode'] ?? ''))])
            ->sortByDesc('min')->values()->all();

        return [
            'judul'           => $data['judul'],
            'deskripsi'       => $data['deskripsi'] ?? null,
            'bagian'          => $data['bagian'],
            'skala_maks'      => (int) $data['skala_maks'],
            'label_min'       => $data['label_min'],
            'label_maks'      => $data['label_maks'],
            'aturan_predikat' => $aturan,
            'departemen_id'   => $data['departemen_id'] ?? null,
            'status'          => $data['status'],
        ];
    }

    /** Samakan pertanyaan di database dengan isian form: perbarui yang ada, tambah yang baru, hapus yang dibuang. */
    private function simpanKriteria(FormPenilaian $form, array $baris): void
    {
        $idSah   = $form->kriteria()->pluck('id')->all();
        $dipakai = [];

        foreach (array_values($baris) as $urutan => $b) {
            $isi = [
                'nama'       => $b['nama'],
                'keterangan' => $b['keterangan'] ?? null,
                'tipe'       => $b['tipe'],
                'wajib'      => (bool) ($b['wajib'] ?? false),
                'urutan'     => $urutan,
            ];

            if (! empty($b['id']) && in_array((int) $b['id'], $idSah, true)) {
                $form->kriteria()->whereKey($b['id'])->update($isi);
                $dipakai[] = (int) $b['id'];
            } else {
                $dipakai[] = $form->kriteria()->create($isi)->id;
            }
        }

        // Jawaban lama aman: penilaian_nilai menyimpan salinan teks pertanyaannya.
        $form->kriteria()->whereNotIn('id', $dipakai)->delete();
    }

    private function hapusBanner(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function adminId(): ?int
    {
        return config('auth.guards.admin') ? Auth::guard('admin')->id() : null;
    }
}

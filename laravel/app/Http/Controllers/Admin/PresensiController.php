<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMagang;
use App\Models\LogPerubahanStatus;
use App\Models\SesiPresensi;
use App\Models\User;
use App\Support\KalenderKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PresensiController extends Controller
{
    public function index(Request $r)
    {
        $tanggal = Carbon::parse($r->input('tanggal', today()->toDateString()))->startOfDay();

        // Hosting gratis tidak punya cron/CLI, jadi perawatan harian (pemulihan presensi 1 sesi, susulan auto-ACC)
        // dan penandaan magang yang sudah lewat dijalankan otomatis saat admin membuka halaman ini (QC-098, QC-108).
        SesiPresensi::tutupHariOtomatis();
        SesiPresensi::autoAccHari($tanggal); // susul auto-ACC untuk laporan yang masuk sebelum fitur aktif
        DataMagang::tandaiSelesai();

        // dataMagang di-eager load: dipakai untuk foto dan tanggal mulai/selesai magang.
        $peserta = User::with(['departemen', 'dataMagang'])
            ->where('peran', 'peserta')
            // Peserta yang masa magangnya sudah selesai (atau nonaktif) tidak ditampilkan di halaman presensi.
            // Untuk tanggal lama, peserta tetap muncul selama tanggal itu masih dalam masa magangnya.
            ->where(function($q) use($tanggal){
                $q->whereDoesntHave('dataMagang')
                  ->orWhereHas('dataMagang', fn($d)=>$d->where('status_magang','ACTIVE')
                      ->where(fn($w)=>$w->whereNull('tgl_selesai')->orWhere('tgl_selesai','>=',$tanggal->toDateString())));
            })
            ->when($r->q, fn($q,$v)=>$q->where('name','like',"%{$v}%"))
            ->when($r->departemen, fn($q,$v)=>$q->whereHas('departemen', fn($d)=>$d->where('nama',$v)))
            ->orderBy('name')->get();

        $ids = $peserta->pluck('id');
        $sesi = SesiPresensi::with('laporanHarian')
            ->whereDate('tanggal',$tanggal)
            ->whereIn('user_id',$ids)->get()
            ->groupBy('user_id');

        // Ambil log TERBARU per peserta. latest('id') mengurutkan terbaru lebih dulu,
        // dan unique('user_id') menyimpan yang pertama (terbaru). Jangan memakai keyBy
        // langsung: keyBy menyimpan item TERAKHIR, yaitu log yang paling lama.
        $logs = LogPerubahanStatus::whereDate('tanggal',$tanggal)
            ->whereIn('user_id',$ids)->latest('id')->get()->unique('user_id')->keyBy('user_id');

        // Rekap kehadiran satu bulan (bulan dari tanggal terpilih), mengikuti filter nama & departemen.
        $rekap = $this->rekapBulanan($peserta, $tanggal);

        $rows = $peserta->map(fn(User $u)=>$this->payload(
            $u, $sesi->get($u->id,collect()), $logs->get($u->id), $tanggal, $rekap['per_user'][$u->id] ?? null
        ));

        $stat=[
            'hadir'=>$rows->where('status','hadir')->count(),
            'izin'=>$rows->where('status','izin')->count(),
            'sakit'=>$rows->where('status','sakit')->count(),
            'alpha'=>$rows->where('status','alpha')->count(),
            'acc'=>$rows->where('catatan_state','menunggu_acc')->count(),
        ];
        // Tombol Auto ACC menjangkau: (1) presensi 2 sesi yang laporannya menunggu, (2) presensi PAGI saja
        // (Hadir + peringatan "belum absen sore"), dan (3) presensi SORE saja yang laporannya menunggu.
        $stat['acc_lengkap']=$rows->filter(fn($x)=>$x['catatan_state']==='menunggu_acc' && $x['ada_pagi'] && $x['ada_sore'])->count();
        $stat['acc_pagi']=$rows->filter(fn($x)=>$x['ada_pagi'] && !$x['ada_sore'] && in_array($x['catatan_state'],['belum_absen_sore','menunggu_acc'],true))->count();
        $stat['acc_sore']=$rows->filter(fn($x)=>$x['catatan_state']==='menunggu_acc' && !$x['ada_pagi'] && $x['ada_sore'])->count();
        $stat['acc_semua']=$stat['acc_lengkap']+$stat['acc_pagi']+$stat['acc_sore'];

        if($r->status){
            $rows=$rows->filter(fn($x)=>$r->status==='kosong' ? $x['status']===null : $x['status']===$r->status);
        }

        $qrBaru=null;
        if($id=session('qr_peserta_id')){
            $u=User::where('peran','peserta')->find($id);
            $qrBaru=$u ? $this->payload($u,collect(),null,$tanggal) : null;
        }

        return view('admin.presensi.index',[
            'rows'=>$rows->values(),'stat'=>$stat,'tanggal'=>$tanggal,'rekap'=>$rekap,
            'prev'=>$tanggal->copy()->subDay()->toDateString(),
            'next'=>$tanggal->copy()->addDay()->toDateString(),
            'departemen'=>\App\Models\Departemen::orderBy('nama')->pluck('nama'),
            'qrBaru'=>$qrBaru,
            'laporanAcc'=>(bool)config('prakerin.laporan_popup_acc', true),
            'infoLibur'=>KalenderKerja::infoLibur($tanggal),
            'infoPengganti'=>KalenderKerja::infoPengganti($tanggal),
        ]);
    }

    /** Presensi pagi tanpa presensi sore di hari yang sama (satu sesi) -> tidak punya laporan harian. */
    private function sesiTunggal(SesiPresensi $p): bool
    {
        return $p->sesi==='pagi'
            && !SesiPresensi::where('user_id',$p->user_id)->whereDate('tanggal',$p->tanggal)->where('sesi','sore')->exists();
    }

    public function approve(SesiPresensi $presensi)
    {
        $presensi->load('laporanHarian');

        // Presensi pagi saja tidak punya laporan harian: admin/HRD bisa langsung meng-ACC.
        if($this->sesiTunggal($presensi)){
            $presensi->update(['status_persetujuan'=>'disetujui','disetujui_oleh'=>null,'catatan_approval'=>null]);

            return back()->with('success','Presensi disetujui.');
        }

        if(!$presensi->laporanHarian){
            return back()->with('error','Laporan belum diisi, belum bisa disetujui.');
        }

        DB::transaction(function() use($presensi){
            $presensi->update([
                'status_persetujuan'=>'disetujui',
                'disetujui_oleh'=>null,
                'catatan_approval'=>null,
            ]);
            $lap=$presensi->laporanHarian;
            $lap->update([
                'status_review'=>'disetujui',
                'direview_oleh'=>null,
                'direview_pada'=>now(),
            ]);
        });

        return back()->with('success','Catatan harian disetujui.');
    }

    /** Tolak presensi sore + laporannya (muncul di popup Laporan, hanya untuk hari berjalan). */
    public function reject(SesiPresensi $presensi)
    {
        abort_unless($presensi->sesi==='sore' || $this->sesiTunggal($presensi),404);
        $presensi->load('laporanHarian');

        DB::transaction(function() use($presensi){
            $presensi->update([
                'status_persetujuan'=>'ditolak',
                'disetujui_oleh'=>null,
            ]);
            $presensi->laporanHarian?->update([
                'status_review'=>'ditolak',
                'direview_oleh'=>null,
                'direview_pada'=>now(),
            ]);
        });

        return back()->with('success','Presensi dan laporan ditolak.');
    }

    public function approveSemua(Request $r)
    {
        $d=$r->validate([
            'tanggal'=>'required|date',
            'departemen'=>'nullable|string',
            'q'=>'nullable|string',
        ]);

        $filterUser=function($q) use($d){
            $q->where('peran','peserta')
              ->when($d['departemen']??null,fn($q,$v)=>$q->whereHas('departemen',fn($dd)=>$dd->where('nama',$v)))
              ->when($d['q']??null,fn($q,$v)=>$q->where('name','like',"%{$v}%"));
        };

        // 1) Presensi 2 sesi (pagi + sore) yang laporan hariannya sudah dikirim dan masih menunggu.
        $dua=SesiPresensi::with('laporanHarian')
            ->duaSesi()
            ->whereDate('tanggal',$d['tanggal'])
            ->whereHas('user',$filterUser)
            ->whereHas('laporanHarian',fn($q)=>$q->where('status_review','menunggu'))
            ->get()
            ->filter(fn($s)=>$s->laporanHarian && $s->laporanHarian->status_review==='menunggu');

        // 2) Presensi PAGI saja (belum / tidak absen sore). Statusnya tetap Hadir dengan peringatan;
        //    ACC semua menandainya diterima. Yang sudah disetujui atau ditolak tidak disentuh.
        $pagiSaja=SesiPresensi::whereDate('tanggal',$d['tanggal'])
            ->where('sesi','pagi')
            ->where('status','hadir')
            ->whereIn('status_persetujuan',['auto','menunggu'])
            ->whereHas('user',$filterUser)
            ->whereNotExists(function($s){
                $s->select(DB::raw(1))->from('sesi_presensi as sore')
                  ->whereColumn('sore.user_id','sesi_presensi.user_id')
                  ->whereColumn('sore.tanggal','sesi_presensi.tanggal')
                  ->where('sore.sesi','sore');
            })
            ->get();

        // 3) Presensi SORE saja (belum absen pagi) yang laporannya sudah dikirim dan menunggu.
        $soreSaja=SesiPresensi::with('laporanHarian')
            ->whereDate('tanggal',$d['tanggal'])
            ->where('sesi','sore')
            ->where('status','hadir')
            ->whereHas('user',$filterUser)
            ->whereHas('laporanHarian',fn($q)=>$q->where('status_review','menunggu'))
            ->whereNotExists(function($s){
                $s->select(DB::raw(1))->from('sesi_presensi as pagi')
                  ->whereColumn('pagi.user_id','sesi_presensi.user_id')
                  ->whereColumn('pagi.tanggal','sesi_presensi.tanggal')
                  ->where('pagi.sesi','pagi');
            })
            ->get()
            ->filter(fn($s)=>$s->laporanHarian && $s->laporanHarian->status_review==='menunggu');

        if($dua->isEmpty() && $pagiSaja->isEmpty() && $soreSaja->isEmpty()){
            return back()->with('error','Tidak ada presensi yang menunggu ACC.');
        }

        DB::transaction(function() use($dua,$pagiSaja,$soreSaja){
            foreach($soreSaja as $s){
                $s->update(['status_persetujuan'=>'disetujui','disetujui_oleh'=>null,'catatan_approval'=>null]);
                $s->laporanHarian->update([
                    'status_review'=>'disetujui','direview_oleh'=>null,'direview_pada'=>now()
                ]);
            }
            foreach($dua as $s){
                $s->update(['status_persetujuan'=>'disetujui','disetujui_oleh'=>null]);
                $s->laporanHarian->update([
                    'status_review'=>'disetujui','direview_oleh'=>null,'direview_pada'=>now()
                ]);
            }
            foreach($pagiSaja as $s){
                $s->update(['status_persetujuan'=>'disetujui','disetujui_oleh'=>null,'catatan_approval'=>null]);
            }
        });

        $pesan=[];
        if($dua->isNotEmpty()) $pesan[]=$dua->count().' presensi 2 sesi';
        if($pagiSaja->isNotEmpty()) $pesan[]=$pagiSaja->count().' presensi pagi saja (tetap Hadir, ada peringatan)';
        if($soreSaja->isNotEmpty()) $pesan[]=$soreSaja->count().' presensi sore saja (tetap Hadir, ada peringatan)';

        return back()->with('success',implode(' dan ',$pesan).' disetujui.');
    }

    public function updateStatus(Request $r)
    {
        $d=$r->validate([
            'user_id'=>'required|exists:users,id',
            'tanggal'=>'required|date',
            'status'=>['required',Rule::in(['hadir','izin','sakit','cuti','alpha'])],
            'catatan_admin'=>'nullable|string|max:500',
        ]);

        $u=User::where('peran','peserta')->findOrFail($d['user_id']);

        LogPerubahanStatus::create([
            'user_id'=>$u->id,
            'tanggal'=>$d['tanggal'],
            'status_baru'=>$d['status'],
            'catatan'=>$d['catatan_admin']??null,
            'diubah_oleh'=>null,
        ]);

        if($d['status']!=='hadir'){
            SesiPresensi::where(['user_id'=>$u->id,'tanggal'=>$d['tanggal']])
                ->update(['status'=>$d['status']]);
        }

        return back()->with('success','Status presensi diperbarui.');
    }

    /**
     * Status satu hari untuk satu peserta. Dipakai SAMA PERSIS oleh tabel harian (payload) dan rekap bulanan.
     *  1. Log koreksi admin terbaru menang.
     *  2. Sesi alpha / ditolak -> alpha. Sesi izin/sakit/cuti -> status itu.
     *  3. Tidak ada presensi sama sekali: pada hari kerja yang SUDAH LEWAT (lewat pukul 00:00) = alpha.
     *     Hari ini belum dihitung. Sebelum tgl mulai / sesudah tgl selesai magang tidak dihitung.
     *  4. Pagi + sore: Hadir setelah di-ACC (manual atau otomatis), sebelum itu belum dihitung.
     *  5. Satu sesi (mis. pagi saja): langsung Hadir (UI memberi peringatan ⚠ "belum absen sore"),
     *     kecuali ditahan karena lokasi mencurigakan dan belum di-ACC.
     */
    private function statusHarian(?string $log, Collection $sesi, Carbon $tgl, ?string $mulai=null, ?string $selesai=null): ?string
    {
        if($log) return $log;
        if($sesi->contains(fn($s)=>$s->status==='alpha' || $s->status_persetujuan==='ditolak')) return 'alpha';
        $bukanHadir=$sesi->first(fn($s)=>$s->status!=='hadir');
        if($bukanHadir) return $bukanHadir->status;

        if($sesi->isEmpty()){
            $k=$tgl->toDateString();
            $dalamMasaMagang=(!$mulai || $k>=$mulai) && (!$selesai || $k<=$selesai);

            return ($dalamMasaMagang && $tgl->lt(today()) && KalenderKerja::hariKerja($tgl)) ? 'alpha' : null;
        }

        $pagi=$sesi->firstWhere('sesi','pagi');
        $sore=$sesi->firstWhere('sesi','sore');

        // Pagi + sore baru dihitung hadir setelah di-ACC admin/HRD (atau auto-ACC).
        if($pagi && $sore) return $this->sudahAcc($sore) ? 'hadir' : null;

        // Satu sesi: hadir, kecuali ditahan karena lokasi mencurigakan.
        return $this->tertahan($sesi->first()) ? null : 'hadir';
    }

    /** Presensi sore dianggap sudah di-ACC bila persetujuannya atau laporan hariannya sudah disetujui. */
    private function sudahAcc(?SesiPresensi $sore): bool
    {
        return $sore && ($sore->status_persetujuan==='disetujui' || $sore->laporanHarian?->status_review==='disetujui');
    }

    /**
     * Presensi yang ditahan karena lokasi mencurigakan dan belum di-ACC. Ciri: status 'menunggu' DAN catatan_approval
     * terisi (diisi saat presensi disimpan). Status 'menunggu' tanpa catatan = sisa penutupan hari lama, bukan alasan menahan.
     */
    private function tertahan(?SesiPresensi $s): bool
    {
        return $s && $s->status_persetujuan==='menunggu' && filled($s->catatan_approval) && !$this->sudahAcc($s);
    }

    /**
     * Rekap kehadiran satu bulan untuk semua peserta di $peserta (sudah terfilter).
     * Hari kerja = menurut Kalender Kerja (Senin-Jumat, tanpa hari libur, plus hari pengganti), dari awal bulan sampai hari ini (atau akhir bulan kalau sudah lewat),
     * dibatasi tgl_mulai / tgl_selesai magang masing-masing peserta. Hanya 2 query untuk seluruh peserta.
     */
    private function rekapBulanan(Collection $peserta, Carbon $tgl): array
    {
        $awal=$tgl->copy()->startOfMonth();
        $akhir=$tgl->copy()->endOfMonth();
        $batas=$akhir->copy()->min(today());

        $hariKerja=[];
        $tglHari=[];
        for($d=$awal->copy(); $d->lte($batas); $d->addDay()){
            if(KalenderKerja::hariKerja($d)){
                $hariKerja[]=$d->toDateString();
                $tglHari[$d->toDateString()]=$d->copy()->startOfDay();
            }
        }

        $ids=$peserta->pluck('id');
        $rentang=[$awal->toDateString(),$akhir->toDateString()];

        $sesi=SesiPresensi::with('laporanHarian')->whereBetween('tanggal',$rentang)
            ->whereIn('user_id',$ids)
            ->get(['id','user_id','tanggal','sesi','status','status_persetujuan','catatan_approval'])
            ->groupBy(fn($s)=>$s->user_id.'|'.Carbon::parse($s->tanggal)->toDateString());

        // Urut id naik: log yang lebih baru menimpa yang lama, jadi yang tersisa adalah log terbaru.
        $log=[];
        LogPerubahanStatus::whereBetween('tanggal',$rentang)
            ->whereIn('user_id',$ids)
            ->orderBy('id')
            ->get(['id','user_id','tanggal','status_baru'])
            ->each(function($l) use(&$log){
                $log[$l->user_id.'|'.Carbon::parse($l->tanggal)->toDateString()]=$l->status_baru;
            });

        $kosong=['hadir'=>0,'izin'=>0,'sakit'=>0,'cuti'=>0,'alpha'=>0,'tanpa_data'=>0,'hari_kerja'=>0];
        $total=$kosong;
        $perUser=[];

        foreach($peserta as $u){
            $dm=$u->dataMagang;
            $mulai=$dm?->tgl_mulai ? Carbon::parse($dm->tgl_mulai)->toDateString() : null;
            $selesai=$dm?->tgl_selesai ? Carbon::parse($dm->tgl_selesai)->toDateString() : null;

            // Awal hitung alpha: tgl mulai magang; tanpa data magang, pakai tanggal akun dibuat (supaya tidak alpha mundur).
            $mulaiAlpha=$mulai ?: $u->created_at?->toDateString();

            $h=$kosong;
            foreach($hariKerja as $t){
                if(($mulai && $t<$mulai) || ($selesai && $t>$selesai)) continue;
                $key=$u->id.'|'.$t;
                $st=$this->statusHarian($log[$key]??null,$sesi->get($key,collect()),$tglHari[$t],$mulaiAlpha,$selesai);
                $h['hari_kerja']++;
                $h[$st ?? 'tanpa_data']++;
            }
            // Peserta baru / belum mulai (belum ada hari kerja yang dihitung) = 0%. Hanya yang magangnya
            // sudah selesai sebelum bulan ini yang tetap kosong (—).
            $selesaiSebelumBulan=$selesai && $selesai<$awal->toDateString();
            $h['persen']=$h['hari_kerja']>0
                ? (int)round($h['hadir']/$h['hari_kerja']*100)
                : ($selesaiSebelumBulan ? null : 0);
            $h['belum_mulai']=$mulai && $mulai>today()->toDateString();
            $perUser[$u->id]=$h;

            foreach($kosong as $k=>$_) $total[$k]+=$h[$k];
        }

        $total['persen']=$total['hari_kerja']>0 ? (int)round($total['hadir']/$total['hari_kerja']*100) : null;

        return [
            'per_user'=>$perUser,
            'total'=>$total,
            'label'=>$tgl->translatedFormat('F Y'),
            'jumlah_peserta'=>$peserta->count(),
            'hari_kerja'=>count($hariKerja),
            'sampai_label'=>$batas->gte($awal) ? $batas->translatedFormat('d F') : null,
        ];
    }

    private function payload(User $u,Collection $sesi,?LogPerubahanStatus $log,Carbon $tgl,?array $bulan=null): array
    {
        $pagi=$sesi->firstWhere('sesi','pagi');
        $sore=$sesi->firstWhere('sesi','sore');
        $lap=$sore?->laporanHarian;

        // Awal hitung alpha: tgl mulai magang; tanpa data magang, pakai tanggal akun dibuat.
        $dm=$u->dataMagang;
        $mulai=$dm?->tgl_mulai ? Carbon::parse($dm->tgl_mulai)->toDateString() : $u->created_at?->toDateString();
        $selesai=$dm?->tgl_selesai ? Carbon::parse($dm->tgl_selesai)->toDateString() : null;

        $status=$this->statusHarian($log?->status_baru,$sesi,$tgl,$mulai,$selesai);

        $catatanState=null;
        if($lap){
            $catatanState=match($lap->status_review){'menunggu'=>'menunggu_acc','ditolak'=>'ditolak',default=>'disetujui'};
        } elseif($pagi && !$sore){
            // Pagi saja: tetap Hadir (⚠). Catatannya "Belum absen sore", bukan Menunggu ACC.
            // Menunggu ACC hanya bila presensi ditahan karena lokasi mencurigakan.
            $catatanState=match(true){
                $pagi->status_persetujuan==='disetujui'=>'disetujui',
                $pagi->status_persetujuan==='ditolak'=>'ditolak',
                $this->tertahan($pagi)=>'menunggu_acc',
                default=>'belum_absen_sore',
            };
        }
        // Target tombol ACC/Tolak: presensi sore, atau presensi pagi saja.
        $target=$sore ?: $pagi;

        // Alasan presensi ditahan (lokasi mencurigakan / perangkat bersama, dll). Membantu admin memahami
        // kenapa sebuah presensi tidak ikut ACC otomatis.
        $alasanTahan=$sesi->filter(fn($s)=>$s->status_persetujuan==='menunggu')
            ->map(fn($s)=>ucfirst($s->sesi).': '.(filled($s->catatan_approval)
                ? trim(preg_replace('/^Otomatis:\s*/','',$s->catatan_approval))
                : 'ditahan, menunggu ACC'))
            ->implode("\n") ?: null;

        // Peringatan yang TIDAK menahan presensi (mis. perangkat bersama): tampil ke admin sebagai informasi.
        $peringatanLokasi=$sesi->filter(fn($s)=>str_contains((string)$s->catatan_approval,'Peringatan:'))
            ->map(fn($s)=>ucfirst($s->sesi).': '.trim(substr((string)$s->catatan_approval,strpos((string)$s->catatan_approval,'Peringatan:')+11)))
            ->implode("\n") ?: null;

        // Alasan baris ini belum / tidak ter-ACC otomatis (muncul saat kursor diarahkan ke baris peserta).
        $alasanHover=null;
        if($sesi->isNotEmpty() && !in_array($catatanState,['disetujui','ditolak'],true)){
            $a=[];
            if(!config('prakerin.auto_acc_lengkap',true)) $a[]='Auto-ACC dimatikan di pengaturan (prakerin.auto_acc_lengkap).';
            foreach($sesi->filter(fn($s)=>$this->tertahan($s)) as $s){
                $a[]='Presensi '.$s->sesi.' ditahan sistem anti-lokasi-palsu: '.trim(preg_replace('/^Otomatis:\s*lokasi mencurigakan\s*/','',$s->catatan_approval),' ()').'.';
            }
            if($sesi->contains(fn($s)=>$s->status!=='hadir')) $a[]='Ada sesi yang bukan berstatus Hadir.';
            if(!$pagi && $sore) $a[]='Belum absen pagi: auto-ACC hanya untuk presensi pagi + sore. ACC lewat popup atau tombol Auto ACC.';
            if($pagi && !$sore) $a[]='Belum absen sore: tetap Hadir, tapi belum bisa ACC otomatis sampai absen sore + laporan masuk.';
            if($pagi && $sore && !$lap) $a[]='Laporan harian belum diisi, jadi belum ada yang di-ACC.';
            $alasanHover=$a ? implode("\n",$a) : null;
        }

        // Teks peringatan (⚠) bila salah satu sesi kosong.
        $peringatan=null;
        if($pagi && !$sore) $peringatan='Belum absen sore';
        elseif($sore && !$pagi) $peringatan='Belum absen pagi';

        // Foto pas disajikan lewat rute admin (bukan alamat /storage) supaya tidak rusak walau APP_URL/subfolder berbeda.
        $fotoPath=$u->dataMagang?->foto_pas;
        $foto=filled($fotoPath)
            ? route('admin.peserta.berkas',['peserta'=>$u,'jenis'=>'foto','v'=>substr(md5($fotoPath),0,8)])
            : $u->foto_profil_url;

        // Data untuk popup detail. Sengaja TIDAK memuat NIK, alamat, dan tanggal lahir
        // karena payload ini tertanam di HTML untuk semua baris; data itu hanya ada di halaman edit.
        $periode=($dm?->tgl_mulai && $dm?->tgl_selesai)
            ? Carbon::parse($dm->tgl_mulai)->translatedFormat('d M Y').' – '.Carbon::parse($dm->tgl_selesai)->translatedFormat('d M Y')
            : $dm?->periode_magang;

        return [
            'user_id'=>$u->id,
            'nama'=>$u->name,
            'departemen'=>optional($u->departemen)->nama ?? '-',
            'nis_nim'=>$u->nis_nim,
            'inisial'=>collect(preg_split('/\s+/',$u->name))->filter()->map(fn($x)=>strtoupper($x[0]))->take(2)->implode(''),
            'foto'=>$foto,
            'tanggal'=>$tgl->toDateString(),
            'tanggal_label'=>$tgl->translatedFormat('d F Y'),
            'tanggal_panjang'=>$tgl->translatedFormat('l, d F Y'),
            'status'=>$status,
            'warning'=>(bool)($pagi xor $sore),
            'peringatan'=>$peringatan,
            'alasan_tahan'=>$alasanTahan,
            'peringatan_lokasi'=>$peringatanLokasi,
            'alasan_hover'=>$alasanHover,
            'auto_acc'=>$catatanState==='disetujui' && str_starts_with((string)$sore?->catatan_approval,SesiPresensi::CATATAN_AUTO_ACC),
            'catatan_admin'=>$log?->catatan,
            'masuk'=>$pagi?->waktu_absen?->format('H:i'),
            'keluar'=>$sore?->waktu_absen?->format('H:i'),
            'laporan'=>$lap?->laporan,
            'catatan_state'=>$catatanState,
            'bulan'=>$bulan,
            'detail'=>[
                'email'=>$u->email,
                'tipe'=>$dm?->tipe_magang ? strtoupper($dm->tipe_magang) : null,
                'jenis_kelamin'=>match($dm?->jenis_kelamin){'L'=>'Laki-laki','P'=>'Perempuan',default=>null},
                'nis_nim'=>$dm?->nis_nim ?: $u->nis_nim,
                'asal_sekolah'=>$dm?->asal_sekolah ?? $u->asal_sekolah,
                'jurusan'=>$dm?->jurusan ?? $u->jurusan,
                'divisi'=>$dm?->divisi,
                'tempat_prakerin'=>$dm?->tempat_prakerin,
                'pembimbing'=>$dm?->pembimbing,
                'no_wa'=>$dm?->no_wa,
                'no_wa_pembimbing'=>$dm?->no_wa_pembimbing,
                'periode'=>$periode,
                'keterangan'=>$dm?->keterangan,
            ],
            'edit_url'=>route('admin.peserta.edit',$u),
            'approve_url'=>$target?->id ? route('admin.presensi.approve',$target) : null,
            'satu_sesi'=>(bool)($pagi && !$sore),
            // Popup "Laporan": selfie kedua sesi + laporan harian (+ ACC/Tolak khusus hari berjalan).
            'selfie_pagi'=>$pagi?->foto_url ? route('admin.arsip.foto',$pagi) : null,
            'selfie_sore'=>$sore?->foto_url ? route('admin.arsip.foto',$sore) : null,
            'ada_pagi'=>(bool)$pagi,
            'ada_sore'=>(bool)$sore,
            'bisa_acc'=>$tgl->isSameDay(today()),
            'tolak_url'=>$target?->id ? route('admin.presensi.reject',$target) : null,
            'qr_url'=>route('admin.peserta.qr.image',$u),
            'qr_download'=>route('admin.peserta.qr.download',$u),
            'hapus_url'=>route('admin.peserta.riwayat.destroy',$u),
        ];
    }
}
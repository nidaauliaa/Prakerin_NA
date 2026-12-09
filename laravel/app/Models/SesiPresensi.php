<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SesiPresensi extends Model
{
    protected $table = 'sesi_presensi';

    protected $fillable = [
        'user_id', 'tanggal', 'sesi', 'waktu_absen', 'lokasi', 'lat', 'lng', 'jarak_meter',
        'akurasi_gps', 'foto_url', 'device_id', 'status', 'status_persetujuan',
        'disetujui_oleh', 'catatan_approval',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'waktu_absen' => 'datetime',
    ];

    /**
     * Presensi 1 sesi (hanya pagi atau hanya sore) TIDAK lagi ditahan "Menunggu ACC" saat hari ditutup.
     * Hasilnya tetap Hadir dengan tanda peringatan (⚠) dan catatan "Belum absen sore".
     *
     * Metode ini sekarang hanya MEMULIHKAN baris lama yang dulu terlanjur dibalik ke 'menunggu' oleh penutupan hari.
     * Cirinya: status 'menunggu' tanpa catatan_approval. Presensi yang ditahan karena lokasi mencurigakan selalu
     * punya catatan_approval, jadi tidak ikut dipulihkan. Aman dijalankan berulang.
     */
    public static function tutupHari(Carbon $tanggal): int
    {
        $idSatuSesi = static::whereDate('tanggal', $tanggal->toDateString())
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) = 1')
            ->pluck('user_id');

        return static::whereDate('tanggal', $tanggal->toDateString())
            ->whereIn('user_id', $idSatuSesi)
            ->where('status_persetujuan', 'menunggu')
            ->whereNull('catatan_approval')
            ->update(['status_persetujuan' => 'auto']);
    }

    /**
     * Presensi yang dulu ditahan HANYA karena perangkat dipakai bersama kini cukup berupa peringatan.
     * Baris lama (status 'menunggu' dengan satu-satunya alasan "perangkat ini juga dipakai ...") dikembalikan ke 'auto'
     * dan alasannya disimpan sebagai "Peringatan:". Baris yang punya alasan lain (ada tanda ';') tidak disentuh.
     */
    public static function pulihkanPerangkatBersama(): int
    {
        $jumlah = 0;

        static::where('status_persetujuan', 'menunggu')
            ->where('catatan_approval', 'like', 'Otomatis: lokasi mencurigakan (perangkat ini juga dipakai%')
            ->where('catatan_approval', 'not like', '%;%')
            ->get()
            ->each(function ($s) use (&$jumlah) {
                $alasan = trim(substr($s->catatan_approval, strlen('Otomatis: lokasi mencurigakan (')), ' )');
                $s->update([
                    'status_persetujuan' => 'auto',
                    'catatan_approval' => 'Peringatan: '.$alasan.')',
                ]);
                $jumlah++;
            });

        return $jumlah;
    }

    /**
     * Perawatan otomatis untuk hosting tanpa cron/CLI: hari ini dan beberapa hari kerja ke belakang.
     *  - memulihkan presensi 1 sesi yang dulu terlanjur "Menunggu ACC" (lihat tutupHari);
     *  - menyusul auto-ACC untuk presensi pagi + sore yang bersih dan laporannya sudah masuk.
     * Dibatasi sekali per 10 menit; gagal pun tidak mengganggu halaman.
     */
    public static function tutupHariOtomatis(int $hariKebelakang = 7): void
    {
        $sekarang = now();

        try {
            if (! Cache::add('tutup-hari-otomatis:'.$sekarang->format('YmdH').intdiv($sekarang->minute, 10), 1, 600)) {
                return;
            }

            static::pulihkanPerangkatBersama();

            for ($i = 0; $i <= $hariKebelakang; $i++) {
                $t = $sekarang->copy()->startOfDay()->subDays($i);
                if (! \App\Support\KalenderKerja::hariKerja($t)) {
                    continue;
                }
                static::tutupHari($t);
                static::autoAccHari($t);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Penanda di catatan_approval untuk membedakan ACC otomatis dari ACC manual HRD (keduanya disetujui_oleh = null). */
    public const CATATAN_AUTO_ACC = 'Otomatis: presensi pagi dan sore lengkap';

    /**
     * Auto-ACC satu peserta pada satu tanggal. Disetujui otomatis HANYA bila semuanya terpenuhi:
     *  - presensi pagi DAN sore ada, keduanya berstatus hadir;
     *  - keduanya bersih: status_persetujuan 'auto' (tidak 'menunggu' karena lokasi mencurigakan, perangkat bersama,
     *    atau di luar jendela waktu, dan tidak 'ditolak');
     *  - laporan harian sudah dikirim dan masih 'menunggu' (yang sudah disetujui/ditolak tidak disentuh).
     * Mengembalikan true bila hari itu baru saja disetujui otomatis. Aman dipanggil berulang.
     */
    public static function autoAccLengkap(int $userId, $tanggal): bool
    {
        if (! config('prakerin.auto_acc_lengkap', true)) {
            return false;
        }

        $sesi = static::with('laporanHarian')
            ->where('user_id', $userId)
            ->whereDate('tanggal', Carbon::parse($tanggal)->toDateString())
            ->get()
            ->keyBy('sesi');

        $pagi = $sesi->get('pagi');
        $sore = $sesi->get('sore');
        $lap = $sore?->laporanHarian;

        if (! $pagi || ! $sore || ! $lap || $lap->status_review !== 'menunggu') {
            return false;
        }

        foreach ([$pagi, $sore] as $s) {
            if ($s->status !== 'hadir' || ! in_array($s->status_persetujuan, ['auto', 'disetujui'], true)) {
                return false; // ditahan / ditolak / bukan hadir -> tetap ACC manual
            }
        }

        // Peringatan (mis. perangkat bersama) tidak menahan auto-ACC, tetapi tetap disimpan agar admin bisa melihatnya.
        $peringatan = null;
        foreach ([$sore, $pagi] as $s) {
            if (str_contains((string) $s->catatan_approval, 'Peringatan:')) {
                $peringatan = trim(substr((string) $s->catatan_approval, strpos((string) $s->catatan_approval, 'Peringatan:')));
                break;
            }
        }

        DB::transaction(function () use ($sore, $lap, $peringatan) {
            $sore->update([
                'status_persetujuan' => 'disetujui',
                'disetujui_oleh' => null,
                'catatan_approval' => self::CATATAN_AUTO_ACC.($peringatan ? ' — '.$peringatan : ''),
            ]);
            $lap->update([
                'status_review' => 'disetujui',
                'direview_oleh' => null,
                'direview_pada' => now(),
            ]);
        });

        return true;
    }

    /**
     * Susul auto-ACC untuk satu tanggal: laporan yang masuk sebelum fitur ini aktif dan masih "Menunggu ACC".
     * Dipanggil saat admin membuka halaman Presensi (hosting tanpa cron). Gagal pun tidak mengganggu halaman.
     */
    public static function autoAccHari(Carbon $tanggal): int
    {
        if (! config('prakerin.auto_acc_lengkap', true)) {
            return 0;
        }

        $jumlah = 0;

        try {
            $userIds = static::whereDate('tanggal', $tanggal->toDateString())
                ->where('sesi', 'sore')
                ->whereHas('laporanHarian', fn ($q) => $q->where('status_review', 'menunggu'))
                ->pluck('user_id');

            foreach ($userIds as $id) {
                if (static::autoAccLengkap((int) $id, $tanggal)) {
                    $jumlah++;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $jumlah;
    }

    /**
     * Presensi SORE yang punya pasangan presensi PAGI pada hari yang sama (user yang sama) = presensi 2 sesi lengkap.
     * Dipakai tombol "Auto ACC" supaya presensi 1 sesi (hanya pagi atau hanya sore) tidak ikut disetujui otomatis.
     */
    public function scopeDuaSesi($query)
    {
        return $query->where('sesi_presensi.sesi', 'sore')->whereExists(function ($s) {
            $s->select(DB::raw(1))
                ->from('sesi_presensi as pagi')
                ->whereColumn('pagi.user_id', 'sesi_presensi.user_id')
                ->whereColumn('pagi.tanggal', 'sesi_presensi.tanggal')
                ->where('pagi.sesi', 'pagi');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function laporanHarian()
    {
        return $this->hasOne(LaporanHarian::class);
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}

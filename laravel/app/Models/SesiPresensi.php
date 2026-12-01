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
     * Tandai presensi yang hanya 1 sesi pada $tanggal sebagai 'menunggu' ACC admin/HRD.
     * Dipakai perintah presensi:tutup-hari dan penutupan otomatis. Aman dijalankan berulang.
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
            ->where('status_persetujuan', 'auto')
            ->update(['status_persetujuan' => 'menunggu']);
    }

    /**
     * Penutupan hari otomatis untuk hosting tanpa cron/CLI (QC-098): hari ini (setelah sesi sore berakhir)
     * dan beberapa hari kerja ke belakang. Dibatasi sekali per 10 menit; gagal pun tidak mengganggu halaman.
     */
    public static function tutupHariOtomatis(int $hariKebelakang = 7): void
    {
        $sekarang = now();

        try {
            if (! Cache::add('tutup-hari-otomatis:'.$sekarang->format('YmdH').intdiv($sekarang->minute, 10), 1, 600)) {
                return;
            }

            $jamTutup = (int) config('prakerin.jendela.sore.selesai', 18);

            for ($i = 0; $i <= $hariKebelakang; $i++) {
                $t = $sekarang->copy()->startOfDay()->subDays($i);
                if ($i === 0 && $sekarang->hour < $jamTutup) {
                    continue; // hari ini belum ditutup
                }
                if (! \App\Support\KalenderKerja::hariKerja($t)) {
                    continue;
                }
                static::tutupHari($t);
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

        DB::transaction(function () use ($sore, $lap) {
            $sore->update([
                'status_persetujuan' => 'disetujui',
                'disetujui_oleh' => null,
                'catatan_approval' => self::CATATAN_AUTO_ACC,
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

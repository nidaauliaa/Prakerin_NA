<?php

namespace App\Console\Commands;

use App\Models\SesiPresensi;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TutupHariPresensi extends Command
{
    protected $signature = 'presensi:tutup-hari {tanggal? : Format Y-m-d, bawaan hari ini}';

    protected $description = 'Pulihkan presensi 1 sesi yang dulu terlanjur "Menunggu ACC" (kini tetap Hadir dengan peringatan) dan susul auto-ACC presensi pagi + sore.';

    public function handle(): int
    {
        $tanggal = $this->argument('tanggal')
            ? Carbon::createFromFormat('!Y-m-d', $this->argument('tanggal'))
            : now()->startOfDay();

        $dipulihkan = SesiPresensi::tutupHari($tanggal);
        $autoAcc = SesiPresensi::autoAccHari($tanggal);

        $this->info("Selesai {$tanggal->toDateString()}: {$dipulihkan} presensi 1 sesi dipulihkan jadi Hadir, {$autoAcc} hari disetujui otomatis.");

        return self::SUCCESS;
    }
}

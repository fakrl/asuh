<?php

namespace App\Filament\Widgets;

use App\Enums\PeristiwaPendidikan;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $ta = $this->filters['tahun_ajaran'] ?? TahunAjaran::current();

        if (! TahunAjaran::isValid($ta)) {
            $ta = TahunAjaran::current();
        }

        [$mulaiTa, $akhirTa] = TahunAjaran::range($ta);

        // 1. Total Anak: tanggal_terdaftar <= akhir TA terpilih
        $totalAnak = MasterAnak::visibleTo()
            ->where('tanggal_terdaftar', '<=', $akhirTa->toDateString())
            ->count();

        // 2. Aktif: jumlah baris riwayat_pendidikan pada TA terpilih dengan status_program = 'Aktif'
        $anakAktif = RiwayatPendidikan::visibleTo()
            ->where('tahun_ajaran', $ta)
            ->where('status_program', StatusProgram::Aktif)
            ->count();

        // 3. Anak Baru: tanggal_terdaftar di dalam range TA terpilih (1 Juli s/d 30 Juni)
        $anakBaru = MasterAnak::visibleTo()
            ->whereBetween('tanggal_terdaftar', [$mulaiTa->toDateString(), $akhirTa->toDateString()])
            ->count();

        // 4. Lulus SMA: peristiwa_pendidikan = 'Lulus' dan tingkat IN ('SMA', 'SMK') pada TA terpilih
        $lulusSma = RiwayatPendidikan::visibleTo()
            ->where('tahun_ajaran', $ta)
            ->where('peristiwa_pendidikan', PeristiwaPendidikan::Lulus)
            ->whereIn('tingkat', [Tingkat::SMA, Tingkat::SMK])
            ->count();

        return [
            Stat::make('Total Anak Terdaftar', (string) $totalAnak)
                ->description("s/d akhir TA {$ta}")
                ->color('primary'),

            Stat::make('Anak Aktif', (string) $anakAktif)
                ->description("Pada TA {$ta}")
                ->color('success'),

            Stat::make('Anak Baru Masuk', (string) $anakBaru)
                ->description("Terdaftar di TA {$ta}")
                ->color('warning'),

            Stat::make('Lulus SMA / SMK', (string) $lulusSma)
                ->description("Tamat program TA {$ta}")
                ->color('info'),
        ];
    }
}

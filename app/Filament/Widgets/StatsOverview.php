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
use Illuminate\Support\Facades\Cache;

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

        $user = auth()->user();
        $scopeKey = $user?->isPic() ? "pic_{$user->area_aa}" : ($user?->role?->value ?? 'guest');
        $ver = Cache::get('siaa_data_version', 1);

        [$totalAnak, $anakAktif, $anakBaru, $lulusSma] = Cache::remember(
            "siaa:stats:v{$ver}:{$ta}:{$scopeKey}",
            now()->addMinutes(5),
            function () use ($ta, $mulaiTa, $akhirTa) {
                $totalAnak = MasterAnak::visibleTo()
                    ->where('tanggal_terdaftar', '<=', $akhirTa->toDateString())
                    ->count();

                $anakAktif = RiwayatPendidikan::visibleTo()
                    ->where('tahun_ajaran', $ta)
                    ->where('status_program', StatusProgram::Aktif)
                    ->count();

                $anakBaru = MasterAnak::visibleTo()
                    ->whereBetween('tanggal_terdaftar', [$mulaiTa->toDateString(), $akhirTa->toDateString()])
                    ->count();

                $lulusSma = RiwayatPendidikan::visibleTo()
                    ->where('tahun_ajaran', $ta)
                    ->where('peristiwa_pendidikan', PeristiwaPendidikan::Lulus)
                    ->whereIn('tingkat', [Tingkat::SMA, Tingkat::SMK])
                    ->count();

                return [$totalAnak, $anakAktif, $anakBaru, $lulusSma];
            }
        );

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

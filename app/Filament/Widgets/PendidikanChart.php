<?php

namespace App\Filament\Widgets;

use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class PendidikanChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Distribusi Jenjang Pendidikan';

    protected ?string $description = 'Grafik batang jumlah anak asuh berdasarkan jenjang pendidikan';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $ta = $this->filters['tahun_ajaran'] ?? TahunAjaran::current();

        $tingkats = ['SD', 'SMP', 'SMA', 'SMK', 'Lainnya'];
        $counts = RiwayatPendidikan::visibleTo()
            ->where('tahun_ajaran', $ta)
            ->selectRaw('tingkat, count(*) as count')
            ->groupBy('tingkat')
            ->pluck('count', 'tingkat')
            ->toArray();

        $data = [];
        foreach ($tingkats as $t) {
            $data[] = $counts[$t] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => "Jumlah Anak (TA {$ta})",
                    'data' => $data,
                    'backgroundColor' => [
                        '#2d7a6e', // SD
                        '#4a7c3f', // SMP
                        '#b8860b', // SMA
                        '#7a5a3c', // SMK
                        '#9a9a90', // Lainnya
                    ],
                ],
            ],
            'labels' => $tingkats,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

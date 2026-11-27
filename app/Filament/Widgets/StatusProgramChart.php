<?php

namespace App\Filament\Widgets;

use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class StatusProgramChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $heading = 'Distribusi Status Program';

    protected ?string $description = 'Grafik donat distribusi status program anak asuh pada tahun ajaran terpilih';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $ta = $this->filters['tahun_ajaran'] ?? TahunAjaran::current();

        $statuses = ['Aktif', 'Lulus', 'Keluar', 'Cuti'];
        $counts = RiwayatPendidikan::visibleTo()
            ->where('tahun_ajaran', $ta)
            ->selectRaw('status_program, count(*) as count')
            ->groupBy('status_program')
            ->pluck('count', 'status_program')
            ->toArray();

        $data = [];
        foreach ($statuses as $s) {
            $data[] = $counts[$s] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Status Program',
                    'data' => $data,
                    'backgroundColor' => [
                        '#2d7a6e', // Aktif - Sage Teal
                        '#4a7c3f', // Lulus - Sage Green
                        '#c0392b', // Keluar - Warm Red
                        '#b8860b', // Cuti - Warm Amber
                    ],
                ],
            ],
            'labels' => $statuses,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}

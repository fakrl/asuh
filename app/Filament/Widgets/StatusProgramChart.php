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
                        '#10b981', // Aktif - Green
                        '#3b82f6', // Lulus - Blue
                        '#ef4444', // Keluar - Red
                        '#f59e0b', // Cuti - Amber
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

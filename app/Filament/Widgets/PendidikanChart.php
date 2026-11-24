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
                        '#f59e0b',
                        '#3b82f6',
                        '#10b981',
                        '#8b5cf6',
                        '#6b7280',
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

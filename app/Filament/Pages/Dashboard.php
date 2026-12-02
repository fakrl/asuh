<?php

namespace App\Filament\Pages;

use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard Ringkasan';

    public function getSubheading(): ?string
    {
        $name = auth()->user()?->name;

        return $name ? "Halo, {$name} — ringkasan perkembangan anak asuh." : null;
    }

    public function mount(): void
    {
        $savedTa = session('dashboard_filter_ta');
        $savedArea = session('dashboard_filter_area');

        if ($savedTa && empty($this->filters['tahun_ajaran'])) {
            $this->filters['tahun_ajaran'] = $savedTa;
        }

        if ($savedArea && empty($this->filters['area_aa'])) {
            $this->filters['area_aa'] = $savedArea;
        }
    }

    public function updatedFilters(): void
    {
        if (isset($this->filters['tahun_ajaran'])) {
            session(['dashboard_filter_ta' => $this->filters['tahun_ajaran']]);
        }

        if (array_key_exists('area_aa', $this->filters ?? [])) {
            session(['dashboard_filter_area' => $this->filters['area_aa']]);
        }
    }

    public function filtersForm(Schema $schema): Schema
    {
        $currentTa = TahunAjaran::current();
        
        $availableTas = RiwayatPendidikan::select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran', 'tahun_ajaran')
            ->toArray();

        if (! array_key_exists($currentTa, $availableTas)) {
            $availableTas = [$currentTa => $currentTa] + $availableTas;
        }

        return $schema->components([
            Select::make('tahun_ajaran')
                ->label('Tahun Ajaran')
                ->options($availableTas)
                ->default($currentTa)
                ->selectablePlaceholder(false),
        ]);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\MasterAnak;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class PencarianAnak extends Widget
{
    protected string $view = 'filament.widgets.pencarian-anak';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public string $query = '';

    public function getResultsProperty(): Collection
    {
        $q = trim($this->query);

        if (strlen($q) < 2) {
            return collect();
        }

        return MasterAnak::visibleTo()
            ->where(function ($builder) use ($q) {
                $builder->where('nama_anak', 'like', "%{$q}%")
                    ->orWhere('id_anak', 'like', "%{$q}%");
            })
            ->limit(20)
            ->get();
    }
}

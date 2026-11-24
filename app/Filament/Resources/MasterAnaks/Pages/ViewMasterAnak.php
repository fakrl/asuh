<?php

namespace App\Filament\Resources\MasterAnaks\Pages;

use App\Filament\Resources\MasterAnaks\MasterAnakResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMasterAnak extends ViewRecord
{
    protected static string $resource = MasterAnakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}

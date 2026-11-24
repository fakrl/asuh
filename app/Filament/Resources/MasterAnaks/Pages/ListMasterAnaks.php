<?php

namespace App\Filament\Resources\MasterAnaks\Pages;

use App\Filament\Resources\MasterAnaks\MasterAnakResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterAnaks extends ListRecords
{
    protected static string $resource = MasterAnakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

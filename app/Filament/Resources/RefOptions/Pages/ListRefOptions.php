<?php

namespace App\Filament\Resources\RefOptions\Pages;

use App\Filament\Resources\RefOptions\RefOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRefOptions extends ListRecords
{
    protected static string $resource = RefOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

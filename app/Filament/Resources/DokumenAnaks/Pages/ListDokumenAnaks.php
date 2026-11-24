<?php

namespace App\Filament\Resources\DokumenAnaks\Pages;

use App\Filament\Resources\DokumenAnaks\DokumenAnakResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDokumenAnaks extends ListRecords
{
    protected static string $resource = DokumenAnakResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

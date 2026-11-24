<?php

namespace App\Filament\Resources\RiwayatKegiatans\Pages;

use App\Filament\Resources\RiwayatKegiatans\RiwayatKegiatanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRiwayatKegiatans extends ListRecords
{
    protected static string $resource = RiwayatKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

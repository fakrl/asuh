<?php

namespace App\Filament\Resources\RiwayatKegiatans\Pages;

use App\Filament\Resources\RiwayatKegiatans\RiwayatKegiatanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRiwayatKegiatan extends EditRecord
{
    protected static string $resource = RiwayatKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        $isAdmin = auth()->user()?->isAdmin();

        return [
            DeleteAction::make()->visible(fn () => $isAdmin),
        ];
    }
}

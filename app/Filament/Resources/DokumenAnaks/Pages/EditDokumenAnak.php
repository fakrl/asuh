<?php

namespace App\Filament\Resources\DokumenAnaks\Pages;

use App\Filament\Resources\DokumenAnaks\DokumenAnakResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDokumenAnak extends EditRecord
{
    protected static string $resource = DokumenAnakResource::class;

    protected function getHeaderActions(): array
    {
        $isAdmin = auth()->user()?->isAdmin();

        return [
            DeleteAction::make()->visible(fn () => $isAdmin),
        ];
    }
}

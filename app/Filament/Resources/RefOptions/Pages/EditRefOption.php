<?php

namespace App\Filament\Resources\RefOptions\Pages;

use App\Filament\Resources\RefOptions\RefOptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRefOption extends EditRecord
{
    protected static string $resource = RefOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

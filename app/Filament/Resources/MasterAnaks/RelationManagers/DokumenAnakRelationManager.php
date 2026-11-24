<?php

namespace App\Filament\Resources\MasterAnaks\RelationManagers;

use App\Filament\Resources\DokumenAnaks\Schemas\DokumenAnakForm;
use App\Filament\Resources\DokumenAnaks\Tables\DokumenAnaksTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class DokumenAnakRelationManager extends RelationManager
{
    protected static string $relationship = 'dokumenAnak';

    protected static ?string $title = 'Dokumen Anak';

    public function form(Schema $schema): Schema
    {
        return DokumenAnakForm::configure($schema, isRelationManager: true);
    }

    public function table(Table $table): Table
    {
        $isViewer = auth()->user()?->isViewer();

        return DokumenAnaksTable::configure($table, isRelationManager: true)
            ->headerActions([
                CreateAction::make()->hidden(fn () => $isViewer),
            ]);
    }
}

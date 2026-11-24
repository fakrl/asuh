<?php

namespace App\Filament\Resources\MasterAnaks\RelationManagers;

use App\Filament\Resources\RiwayatKegiatans\Schemas\RiwayatKegiatanForm;
use App\Filament\Resources\RiwayatKegiatans\Tables\RiwayatKegiatansTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RiwayatKegiatanRelationManager extends RelationManager
{
    protected static string $relationship = 'riwayatKegiatan';

    protected static ?string $title = 'Riwayat Kegiatan';

    public function form(Schema $schema): Schema
    {
        return RiwayatKegiatanForm::configure($schema, isRelationManager: true);
    }

    public function table(Table $table): Table
    {
        $isViewer = auth()->user()?->isViewer();

        return RiwayatKegiatansTable::configure($table, isRelationManager: true)
            ->headerActions([
                CreateAction::make()->hidden(fn () => $isViewer),
            ]);
    }
}

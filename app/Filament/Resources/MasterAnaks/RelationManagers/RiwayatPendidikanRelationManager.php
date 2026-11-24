<?php

namespace App\Filament\Resources\MasterAnaks\RelationManagers;

use App\Filament\Resources\RiwayatPendidikans\Schemas\RiwayatPendidikanForm;
use App\Filament\Resources\RiwayatPendidikans\Tables\RiwayatPendidikansTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RiwayatPendidikanRelationManager extends RelationManager
{
    protected static string $relationship = 'riwayatPendidikan';

    protected static ?string $title = 'Riwayat Pendidikan';

    public function form(Schema $schema): Schema
    {
        return RiwayatPendidikanForm::configure($schema, isRelationManager: true);
    }

    public function table(Table $table): Table
    {
        $isAdmin = auth()->user()?->isAdmin();
        $isViewer = auth()->user()?->isViewer();

        return RiwayatPendidikansTable::configure($table, isRelationManager: true)
            ->headerActions([
                CreateAction::make()->hidden(fn () => $isViewer),
            ]);
    }
}

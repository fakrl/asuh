<?php

namespace App\Filament\Resources\MasterAnaks;

use App\Filament\Resources\MasterAnaks\Pages\CreateMasterAnak;
use App\Filament\Resources\MasterAnaks\Pages\EditMasterAnak;
use App\Filament\Resources\MasterAnaks\Pages\ListMasterAnaks;
use App\Filament\Resources\MasterAnaks\Pages\ViewMasterAnak;
use App\Filament\Resources\MasterAnaks\RelationManagers\DokumenAnakRelationManager;
use App\Filament\Resources\MasterAnaks\RelationManagers\RiwayatKegiatanRelationManager;
use App\Filament\Resources\MasterAnaks\RelationManagers\RiwayatPendidikanRelationManager;
use App\Filament\Resources\MasterAnaks\Schemas\MasterAnakForm;
use App\Filament\Resources\MasterAnaks\Tables\MasterAnaksTable;
use App\Models\MasterAnak;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MasterAnakResource extends Resource
{
    protected static ?string $model = MasterAnak::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $modelLabel = 'Anak Asuh';

    protected static ?string $pluralModelLabel = 'Anak Asuh';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama_anak';

    public static function form(Schema $schema): Schema
    {
        return MasterAnakForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterAnaksTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleTo()
            ->withStatusTerkini();
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $query = static::getModel()::withStatusTerkini();

        if ($modifyQuery) {
            $modifyQuery($query);
        }

        return $query->find($key);
    }

    public static function getRelations(): array
    {
        return [
            RiwayatPendidikanRelationManager::class,
            RiwayatKegiatanRelationManager::class,
            DokumenAnakRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterAnaks::route('/'),
            'create' => CreateMasterAnak::route('/create'),
            'view' => ViewMasterAnak::route('/{record}'),
            'edit' => EditMasterAnak::route('/{record}/edit'),
        ];
    }
}

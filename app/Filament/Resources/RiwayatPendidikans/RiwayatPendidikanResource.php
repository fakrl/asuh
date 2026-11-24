<?php

namespace App\Filament\Resources\RiwayatPendidikans;

use App\Filament\Resources\RiwayatPendidikans\Pages\CreateRiwayatPendidikan;
use App\Filament\Resources\RiwayatPendidikans\Pages\EditRiwayatPendidikan;
use App\Filament\Resources\RiwayatPendidikans\Pages\ListRiwayatPendidikans;
use App\Filament\Resources\RiwayatPendidikans\Schemas\RiwayatPendidikanForm;
use App\Filament\Resources\RiwayatPendidikans\Tables\RiwayatPendidikansTable;
use App\Models\RiwayatPendidikan;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RiwayatPendidikanResource extends Resource
{
    protected static ?string $model = RiwayatPendidikan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $modelLabel = 'Riwayat Pendidikan';

    protected static ?string $pluralModelLabel = 'Riwayat Pendidikan';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return RiwayatPendidikanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RiwayatPendidikansTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleTo();
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $query = static::getModel()::query();

        if ($modifyQuery) {
            $modifyQuery($query);
        }

        return $query->find($key);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRiwayatPendidikans::route('/'),
            'create' => CreateRiwayatPendidikan::route('/create'),
            'edit' => EditRiwayatPendidikan::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\RiwayatKegiatans;

use App\Filament\Resources\RiwayatKegiatans\Pages\CreateRiwayatKegiatan;
use App\Filament\Resources\RiwayatKegiatans\Pages\EditRiwayatKegiatan;
use App\Filament\Resources\RiwayatKegiatans\Pages\ListRiwayatKegiatans;
use App\Filament\Resources\RiwayatKegiatans\Schemas\RiwayatKegiatanForm;
use App\Filament\Resources\RiwayatKegiatans\Tables\RiwayatKegiatansTable;
use App\Models\RiwayatKegiatan;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RiwayatKegiatanResource extends Resource
{
    protected static ?string $model = RiwayatKegiatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'Riwayat Kegiatan';

    protected static ?string $pluralModelLabel = 'Riwayat Kegiatan';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return RiwayatKegiatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RiwayatKegiatansTable::configure($table);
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
            'index' => ListRiwayatKegiatans::route('/'),
            'create' => CreateRiwayatKegiatan::route('/create'),
            'edit' => EditRiwayatKegiatan::route('/{record}/edit'),
        ];
    }
}

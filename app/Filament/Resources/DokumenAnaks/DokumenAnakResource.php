<?php

namespace App\Filament\Resources\DokumenAnaks;

use App\Filament\Resources\DokumenAnaks\Pages\CreateDokumenAnak;
use App\Filament\Resources\DokumenAnaks\Pages\EditDokumenAnak;
use App\Filament\Resources\DokumenAnaks\Pages\ListDokumenAnaks;
use App\Filament\Resources\DokumenAnaks\Schemas\DokumenAnakForm;
use App\Filament\Resources\DokumenAnaks\Tables\DokumenAnaksTable;
use App\Models\DokumenAnak;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DokumenAnakResource extends Resource
{
    protected static ?string $model = DokumenAnak::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'Dokumen Anak';

    protected static ?string $pluralModelLabel = 'Dokumen Anak';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return DokumenAnakForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DokumenAnaksTable::configure($table);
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
            'index' => ListDokumenAnaks::route('/'),
            'create' => CreateDokumenAnak::route('/create'),
            'edit' => EditDokumenAnak::route('/{record}/edit'),
        ];
    }
}

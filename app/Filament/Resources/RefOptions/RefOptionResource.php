<?php

namespace App\Filament\Resources\RefOptions;

use App\Filament\Resources\RefOptions\Pages\CreateRefOption;
use App\Filament\Resources\RefOptions\Pages\EditRefOption;
use App\Filament\Resources\RefOptions\Pages\ListRefOptions;
use App\Filament\Resources\RefOptions\Schemas\RefOptionForm;
use App\Filament\Resources\RefOptions\Tables\RefOptionsTable;
use App\Models\RefOption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RefOptionResource extends Resource
{
    protected static ?string $model = RefOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $modelLabel = 'Opsi Referensi';

    protected static ?string $pluralModelLabel = 'Opsi Referensi';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return RefOptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RefOptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRefOptions::route('/'),
            'create' => CreateRefOption::route('/create'),
            'edit' => EditRefOption::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\RefOptions\Schemas;

use App\Models\RefOption;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class RefOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('kategori')
                    ->label('Kategori')
                    ->options([
                        'area_aa' => 'Area AA',
                        'bentuk_kegiatan' => 'Bentuk Kegiatan',
                        'jenis_dokumen' => 'Jenis Dokumen',
                    ])
                    ->required(),

                TextInput::make('nilai')
                    ->label('Nilai')
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        table: 'ref_options',
                        column: 'nilai',
                        ignorable: fn (?RefOption $record) => $record,
                        modifyRuleUsing: function (Unique $rule, $get) {
                            return $rule->where('kategori', $get('kategori'));
                        }
                    ),

                TextInput::make('urutan')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}

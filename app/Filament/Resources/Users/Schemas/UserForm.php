<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Models\RefOption;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->rule(Password::min(10)->mixedCase()->numbers())
                    ->helperText('Minimal 10 karakter, wajib mengandung huruf besar, huruf kecil, dan angka.')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),

                Select::make('role')
                    ->label('Role')
                    ->options([
                        Role::Admin->value => 'Admin',
                        Role::Pic->value => 'PIC',
                        Role::Viewer->value => 'Viewer',
                    ])
                    ->required()
                    ->live(),

                Select::make('area_aa')
                    ->label('Area AA')
                    ->options(fn () => RefOption::byKategori('area_aa')->active()->pluck('nilai', 'nilai'))
                    ->searchable()
                    ->required(fn (Get $get): bool => $get('role') === Role::Pic->value || $get('role') === 'pic')
                    ->rule(
                        Rule::exists('ref_options', 'nilai')
                            ->where('kategori', 'area_aa')
                            ->where('is_active', true)
                    ),

                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}

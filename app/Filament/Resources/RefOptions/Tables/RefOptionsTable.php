<?php

namespace App\Filament\Resources\RefOptions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RefOptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'area_aa' => 'Area AA',
                        'bentuk_kegiatan' => 'Bentuk Kegiatan',
                        'jenis_dokumen' => 'Jenis Dokumen',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'area_aa' => 'primary',
                        'bentuk_kegiatan' => 'success',
                        'jenis_dokumen' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('nilai')
                    ->label('Nilai')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('urutan')
            ->filters([
                SelectFilter::make('kategori')
                    ->label('Kategori')
                    ->options([
                        'area_aa' => 'Area AA',
                        'bentuk_kegiatan' => 'Bentuk Kegiatan',
                        'jenis_dokumen' => 'Jenis Dokumen',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

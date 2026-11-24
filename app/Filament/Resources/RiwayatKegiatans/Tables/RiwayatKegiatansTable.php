<?php

namespace App\Filament\Resources\RiwayatKegiatans\Tables;

use App\Enums\Role;
use App\Models\RefOption;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class RiwayatKegiatansTable
{
    public static function configure(Table $table, bool $isRelationManager = false): Table
    {
        $isAdmin = auth()->user()?->isAdmin();
        $columns = [
            TextColumn::make('tanggal_kegiatan')
                ->label('Tanggal')
                ->date('d/m/Y')
                ->sortable()
                ->weight('semibold'),
        ];

        if (! $isRelationManager) {
            $columns[] = TextColumn::make('anak.nama_anak')
                ->label('Nama Anak')
                ->searchable()
                ->sortable()
                ->weight('bold');
        }

        $columns = array_merge($columns, [
            TextColumn::make('bentuk_kegiatan')
                ->label('Bentuk Kegiatan')
                ->badge()
                ->color('info')
                ->sortable(),

            TextColumn::make('nama_kegiatan')
                ->label('Nama Kegiatan')
                ->searchable(),

            TextColumn::make('tahun_ajaran_laporan')
                ->label('TA Laporan')
                ->sortable(),

            TextColumn::make('nominal')
                ->label('Nominal SPP')
                ->money('IDR', locale: 'id')
                ->placeholder('-')
                ->toggleable(isToggledHiddenByDefault: true),

            TextColumn::make('wilayah')
                ->label('Wilayah')
                ->toggleable(isToggledHiddenByDefault: true),

            TextColumn::make('pic')
                ->label('PIC')
                ->toggleable(isToggledHiddenByDefault: true),
        ]);

        return $table
            ->columns($columns)
            ->defaultSort('tanggal_kegiatan', 'desc')
            ->filters([
                SelectFilter::make('bentuk_kegiatan')
                    ->label('Bentuk Kegiatan')
                    ->options(fn () => RefOption::byKategori('bentuk_kegiatan')->active()->pluck('nilai', 'nilai')),
            ])
            ->headerActions([
                ExportAction::make()
                    ->visible(fn () => in_array(auth()->user()?->role, [Role::Admin, Role::Pic]))
                    ->exports([
                        ExcelExport::make()->fromTable(),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => $isAdmin),
            ])
            ->toolbarActions([
                ExportBulkAction::make()
                    ->visible(fn () => in_array(auth()->user()?->role, [Role::Admin, Role::Pic])),
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => $isAdmin),
                ]),
            ]);
    }
}

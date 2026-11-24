<?php

namespace App\Filament\Resources\RiwayatPendidikans\Tables;

use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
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

class RiwayatPendidikansTable
{
    public static function configure(Table $table, bool $isRelationManager = false): Table
    {
        $isAdmin = auth()->user()?->isAdmin();
        $columns = [];

        if (! $isRelationManager) {
            $columns[] = TextColumn::make('anak.nama_anak')
                ->label('Nama Anak')
                ->searchable()
                ->sortable()
                ->weight('bold');
        }

        $columns = array_merge($columns, [
            TextColumn::make('tahun_ajaran')
                ->label('Tahun Ajaran')
                ->sortable()
                ->weight('semibold'),

            TextColumn::make('tingkat')
                ->label('Tingkat')
                ->badge()
                ->formatStateUsing(fn ($state) => $state instanceof Tingkat ? $state->value : $state),

            TextColumn::make('kelas')
                ->label('Kelas')
                ->sortable(),

            TextColumn::make('nama_sekolah')
                ->label('Nama Sekolah')
                ->searchable(),

            TextColumn::make('status_program')
                ->label('Status Program')
                ->badge()
                ->color(fn ($state) => match ($state instanceof StatusProgram ? $state->value : $state) {
                    'Aktif' => 'success',
                    'Lulus' => 'info',
                    'Keluar' => 'danger',
                    default => 'warning',
                }),

            TextColumn::make('peristiwa_pendidikan')
                ->label('Peristiwa Akhir')
                ->badge()
                ->default('-')
                ->color(fn ($state) => match ($state instanceof PeristiwaPendidikan ? $state->value : $state) {
                    'Lulus' => 'info',
                    'Putus Sekolah' => 'danger',
                    'Naik Kelas' => 'success',
                    default => 'gray',
                }),

            TextColumn::make('tanggal_penetapan')
                ->label('Tgl Penetapan')
                ->date('d/m/Y')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ]);

        return $table
            ->columns($columns)
            ->defaultSort('tahun_ajaran', 'desc')
            ->filters([
                SelectFilter::make('status_program')
                    ->label('Status Program')
                    ->options([
                        StatusProgram::Aktif->value => 'Aktif',
                        StatusProgram::Lulus->value => 'Lulus',
                        StatusProgram::Keluar->value => 'Keluar',
                        StatusProgram::Cuti->value => 'Cuti',
                    ]),

                SelectFilter::make('tingkat')
                    ->label('Tingkat')
                    ->options([
                        Tingkat::SD->value => 'SD',
                        Tingkat::SMP->value => 'SMP',
                        Tingkat::SMA->value => 'SMA',
                        Tingkat::SMK->value => 'SMK',
                        Tingkat::Lainnya->value => 'Lainnya',
                    ]),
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

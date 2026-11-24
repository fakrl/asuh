<?php

namespace App\Filament\Resources\DokumenAnaks\Tables;

use App\Enums\Role;
use App\Enums\StatusDokumen;
use App\Models\DokumenAnak;
use App\Models\RefOption;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class DokumenAnaksTable
{
    public static function configure(Table $table, bool $isRelationManager = false): Table
    {
        $isAdmin = auth()->user()?->isAdmin();
        $columns = [
            TextColumn::make('jenis_dokumen')
                ->label('Jenis Dokumen')
                ->badge()
                ->color('info')
                ->sortable(),
        ];

        if (! $isRelationManager) {
            $columns[] = TextColumn::make('anak.nama_anak')
                ->label('Nama Anak')
                ->searchable()
                ->sortable()
                ->weight('bold');
        }

        $columns = array_merge($columns, [
            TextColumn::make('status_dokumen')
                ->label('Status')
                ->badge()
                ->color(fn ($state) => match ($state instanceof StatusDokumen ? $state->value : $state) {
                    'Tersedia' => 'success',
                    'Belum tersedia' => 'danger',
                    default => 'warning',
                }),

            TextColumn::make('tahun_ajaran')
                ->label('Tahun Ajaran')
                ->default('-')
                ->sortable(),

            TextColumn::make('nama_file')
                ->label('Nama File / Keterangan')
                ->searchable()
                ->default('-'),

            TextColumn::make('tanggal_dokumen')
                ->label('Tgl Dokumen')
                ->date('d/m/Y')
                ->default('-')
                ->sortable(),
        ]);

        return $table
            ->columns($columns)
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('jenis_dokumen')
                    ->label('Jenis Dokumen')
                    ->options(fn () => RefOption::byKategori('jenis_dokumen')->active()->pluck('nilai', 'nilai')),

                SelectFilter::make('status_dokumen')
                    ->label('Status Dokumen')
                    ->options([
                        StatusDokumen::Tersedia->value => 'Tersedia',
                        StatusDokumen::BelumTersedia->value => 'Belum tersedia',
                        StatusDokumen::PerluDiperbarui->value => 'Perlu diperbarui',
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
                Action::make('buka')
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('primary')
                    ->url(fn (DokumenAnak $record): ?string => $record->link_dokumen)
                    ->openUrlInNewTab()
                    ->visible(fn (DokumenAnak $record): bool => filled($record->link_dokumen)),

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

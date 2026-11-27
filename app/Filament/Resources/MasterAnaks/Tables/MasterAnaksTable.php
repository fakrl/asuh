<?php

namespace App\Filament\Resources\MasterAnaks\Tables;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RefOption;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class MasterAnaksTable
{
    public static function configure(Table $table): Table
    {
        $user = auth()->user();
        $isAdmin = $user?->isAdmin();

        return $table
            ->searchPlaceholder('Cari nama anak atau ID (AA-XXXXX)...')
            ->emptyStateHeading('Belum ada data anak asuh')
            ->emptyStateDescription('Tambahkan data anak asuh baru atau sesuaikan filter pencarian.')
            ->columns([
                TextColumn::make('id_anak')
                    ->label('ID Anak')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('nama_anak')
                    ->label('Nama Anak')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('jenis_kelamin')
                    ->label('L/P')
                    ->formatStateUsing(fn ($state) => $state instanceof JenisKelamin ? $state->value : $state)
                    ->badge()
                    ->color(fn ($state) => ($state instanceof JenisKelamin ? $state->value : $state) === 'Laki-laki' ? 'info' : 'danger')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('tanggal_lahir')
                    ->label('Tgl Lahir (Usia)')
                    ->formatStateUsing(function (MasterAnak $record): string {
                        $tgl = $record->tanggal_lahir?->format('d/m/Y') ?? '-';
                        $usia = $record->usia;
                        return $usia !== null ? "{$tgl} ({$usia} th)" : $tgl;
                    })
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('no_kk_display')
                    ->label('No. KK')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('area_aa')
                    ->label('Area AA')
                    ->badge()
                    ->sortable(),

                TextColumn::make('tanggal_terdaftar')
                    ->label('Terdaftar')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status_terkini')
                    ->label('Status Terkini')
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        str_contains((string) $state, 'Aktif') => 'primary',
                        str_contains((string) $state, 'Lulus') => 'success',
                        str_contains((string) $state, 'Keluar'), str_contains((string) $state, 'Putus') => 'danger',
                        str_contains((string) $state, 'Cuti') => 'warning',
                        default => 'gray',
                    }),
            ])
            ->recordClasses(fn (MasterAnak $record) => match (true) {
                str_contains($record->status_terkini, 'Keluar'), str_contains($record->status_terkini, 'Putus') => 'siaa-row-danger',
                str_contains($record->status_terkini, 'Lulus') => 'siaa-row-success',
                str_contains($record->status_terkini, 'Cuti') => 'siaa-row-warning',
                default => null,
            })
            ->defaultSort('id_anak', 'desc')
            ->filters([
                SelectFilter::make('area_aa')
                    ->label('Area AA')
                    ->options(fn () => RefOption::byKategori('area_aa')->active()->pluck('nilai', 'nilai')),

                SelectFilter::make('jenis_kelamin')
                    ->label('Jenis Kelamin')
                    ->options([
                        JenisKelamin::LakiLaki->value => 'Laki-laki',
                        JenisKelamin::Perempuan->value => 'Perempuan',
                    ]),

                TrashedFilter::make()
                    ->visible(fn () => $isAdmin),
            ])
            ->headerActions([
                ExportAction::make()
                    ->visible(fn () => in_array(auth()->user()?->role, [Role::Admin, Role::Pic]))
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withColumns([
                                Column::make('id_anak')->heading('ID Anak'),
                                Column::make('nama_anak')->heading('Nama Anak'),
                                Column::make('jenis_kelamin')->heading('L/P')
                                    ->formatStateUsing(fn ($record) => $record->jenis_kelamin instanceof JenisKelamin ? $record->jenis_kelamin->value : $record->jenis_kelamin),
                                Column::make('tempat_lahir')->heading('Tempat Lahir'),
                                Column::make('tanggal_lahir')->heading('Tanggal Lahir')
                                    ->formatStateUsing(fn ($record) => $record->tanggal_lahir?->format('Y-m-d')),
                                Column::make('no_kk')->heading('No. KK')
                                    ->formatStateUsing(function ($state, $record) {
                                        $user = auth()->user();
                                        if ($user?->isAdmin() || ($user?->isPic() && $user?->area_aa === $record?->area_aa)) {
                                            return $record?->no_kk;
                                        }
                                        return $record?->no_kk_display;
                                    }),
                                Column::make('area_aa')->heading('Area AA'),
                                Column::make('tanggal_terdaftar')->heading('Tanggal Terdaftar')
                                    ->formatStateUsing(fn ($record) => $record->tanggal_terdaftar?->format('Y-m-d')),
                                Column::make('status_terkini')->heading('Status Terkini'),
                            ]),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => $isAdmin),
                RestoreAction::make()->visible(fn () => $isAdmin),
                ForceDeleteAction::make()->visible(fn () => $isAdmin),
            ])
            ->toolbarActions([
                ExportBulkAction::make()
                    ->visible(fn () => in_array(auth()->user()?->role, [Role::Admin, Role::Pic]))
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Export Data')
                    ->modalDescription(fn ($records) => "Anda akan mengekspor {$records->count()} data anak asuh. Lanjutkan?"),
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => $isAdmin),
                    RestoreBulkAction::make()->visible(fn () => $isAdmin),
                    ForceDeleteBulkAction::make()->visible(fn () => $isAdmin),
                ]),
            ]);
    }
}

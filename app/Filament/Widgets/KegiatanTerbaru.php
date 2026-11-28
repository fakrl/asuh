<?php

namespace App\Filament\Widgets;

use App\Models\RiwayatKegiatan;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class KegiatanTerbaru extends BaseWidget
{
    protected static ?string $heading = '10 Kegiatan Terbaru';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                RiwayatKegiatan::visibleTo()
                    ->with('anak')
                    ->orderByDesc('tanggal_kegiatan')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('tanggal_kegiatan')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('anak.nama_anak')
                    ->label('Nama Anak')
                    ->weight('bold')
                    ->color('primary')
                    ->html()
                    ->formatStateUsing(function (?string $state): string {
                        $name = e($state ?? '-');
                        $parts = preg_split('/\s+/', trim($state ?? ''));
                        $initials = e(strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . mb_substr($parts[1] ?? '', 0, 1)));

                        return "<span class=\"inline-flex items-center gap-2\"><span class=\"profil-avatar-sm\" aria-hidden=\"true\">{$initials}</span><span>{$name}</span></span>";
                    })
                    ->url(fn (RiwayatKegiatan $record) => $record->anak ? url("/admin/profil-anak/{$record->anak->id_anak}") : null),

                TextColumn::make('bentuk_kegiatan')
                    ->label('Bentuk Kegiatan')
                    ->badge()
                    ->color('info'),

                TextColumn::make('nama_kegiatan')
                    ->label('Nama Kegiatan'),

                TextColumn::make('pic')
                    ->label('PIC')
                    ->default('-'),
            ])
            ->emptyStateHeading('Belum ada kegiatan tercatat')
            ->emptyStateDescription('Belum ada kegiatan tercatat untuk tahun ajaran ini.')
            ->paginated(false);
    }
}

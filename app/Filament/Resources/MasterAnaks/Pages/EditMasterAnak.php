<?php

namespace App\Filament\Resources\MasterAnaks\Pages;

use App\Filament\Resources\MasterAnaks\MasterAnakResource;
use App\Models\MasterAnak;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditMasterAnak extends EditRecord
{
    protected static string $resource = MasterAnakResource::class;

    protected function getHeaderActions(): array
    {
        $isAdmin = auth()->user()?->isAdmin();

        return [
            DeleteAction::make()->visible(fn () => $isAdmin),
            RestoreAction::make()->visible(fn () => $isAdmin),
            ForceDeleteAction::make()->visible(fn () => $isAdmin),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if (filled($record->no_kk)) {
            $otherKk = MasterAnak::where('no_kk', $record->no_kk)
                ->where('id', '!=', $record->id)
                ->get();

            if ($otherKk->isNotEmpty()) {
                $names = $otherKk->map(fn ($a) => "{$a->nama_anak} ({$a->id_anak})")->implode(', ');
                Notification::make()
                    ->warning()
                    ->title('Perhatian: Duplikat Nomor KK')
                    ->body("Nomor KK ini sama dengan anak lain: {$names}. Kemungkinan saudara kandung.")
                    ->persistent()
                    ->send();
            }
        }

        $otherIdentity = MasterAnak::where('nama_anak', $record->nama_anak)
            ->where('tanggal_lahir', $record->tanggal_lahir)
            ->where('id', '!=', $record->id)
            ->get();

        if ($otherIdentity->isNotEmpty()) {
            $names = $otherIdentity->map(fn ($a) => "{$a->nama_anak} ({$a->id_anak})")->implode(', ');
            Notification::make()
                ->warning()
                ->title('Perhatian: Duplikat Nama & Tanggal Lahir')
                ->body("Ditemukan anak dengan nama dan tanggal lahir yang sama persis: {$names}.")
                ->persistent()
                ->send();
        }
    }
}

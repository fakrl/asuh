<?php

namespace App\Filament\Resources\RiwayatKegiatans\Pages;

use App\Filament\Resources\RiwayatKegiatans\RiwayatKegiatanResource;
use App\Models\MasterAnak;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateRiwayatKegiatan extends CreateRecord
{
    protected static string $resource = RiwayatKegiatanResource::class;

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        $anak = $record->anak;

        if ($anak && $record->tanggal_kegiatan && $anak->tanggal_terdaftar) {
            $tglKegiatan = Carbon::parse($record->tanggal_kegiatan);
            $tglTerdaftar = Carbon::parse($anak->tanggal_terdaftar);

            if ($tglKegiatan->lt($tglTerdaftar)) {
                Notification::make()
                    ->warning()
                    ->title('Perhatian: Tanggal Kegiatan Sebelum Tanggal Terdaftar')
                    ->body("Tanggal kegiatan ({$tglKegiatan->format('d/m/Y')}) lebih awal dari tanggal anak terdaftar ({$tglTerdaftar->format('d/m/Y')}).")
                    ->persistent()
                    ->send();
            }
        }
    }
}

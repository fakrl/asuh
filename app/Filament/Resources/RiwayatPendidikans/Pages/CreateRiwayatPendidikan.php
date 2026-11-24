<?php

namespace App\Filament\Resources\RiwayatPendidikans\Pages;

use App\Filament\Resources\RiwayatPendidikans\RiwayatPendidikanResource;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateRiwayatPendidikan extends CreateRecord
{
    protected static string $resource = RiwayatPendidikanResource::class;

    protected function beforeCreate(): void
    {
        $data = $this->data;
        $user = auth()->user();
        $anakId = $data['anak_id'];

        $terakhir = RiwayatPendidikan::where('anak_id', $anakId)
            ->orderByDesc('tahun_ajaran')
            ->first();

        if ($terakhir) {
            $statusTerakhir = is_object($terakhir->status_program) ? $terakhir->status_program->value : (string) $terakhir->status_program;
            if (in_array($statusTerakhir, ['Lulus', 'Keluar'], true)) {
                if (! $user->isAdmin()) {
                    Notification::make()
                        ->danger()
                        ->title('Ditolak')
                        ->body('Anak asuh sudah Lulus atau Keluar dari program. Hanya Admin yang dapat mendaftarkan riwayat baru.')
                        ->persistent()
                        ->send();

                    throw ValidationException::withMessages([
                        'tahun_ajaran' => 'Anak asuh sudah berstatus Lulus atau Keluar dari program.',
                    ]);
                }

                // Jika Admin, wajib mengisi catatan
                if (blank($data['catatan'] ?? null)) {
                    throw ValidationException::withMessages([
                        'catatan' => 'Admin wajib mengisi catatan saat mendaftarkan riwayat baru untuk anak yang sudah Lulus atau Keluar.',
                    ]);
                }
            }
        }
    }
}

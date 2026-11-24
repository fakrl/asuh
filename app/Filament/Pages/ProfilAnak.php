<?php

namespace App\Filament\Pages;

use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Support\DriveLink;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ProfilAnak extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected string $view = 'filament.pages.profil-anak';

    protected static ?string $title = 'Profil Anak Asuh';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'profil-anak/{id_anak?}';

    public ?string $id_anak = null;

    public ?MasterAnak $anak = null;

    public ?array $selectedKegiatan = null;

    public function mount(?string $id_anak = null): void
    {
        $this->id_anak = $id_anak;

        if ($this->id_anak) {
            $this->loadAnak($this->id_anak);
        }
    }

    public function updatedIdAnak(?string $value): void
    {
        if ($value) {
            $this->loadAnak($value);
        } else {
            $this->anak = null;
        }
    }

    public function loadAnak(string $idAnak): void
    {
        $query = MasterAnak::withTrashed();

        // Cari berdasarkan id_anak atau id
        $anak = $query->where('id_anak', $idAnak)
            ->orWhere('id', $idAnak)
            ->first();

        if (! $anak) {
            abort(404, 'Anak asuh tidak ditemukan.');
        }

        $user = auth()->user();

        // Policy check: PIC hanya boleh melihat areanya
        if ($user && $user->isPic() && $anak->area_aa !== $user->area_aa) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data anak ini.');
        }

        $this->anak = $anak->load([
            'riwayatPendidikan' => fn ($q) => $q->orderBy('tahun_ajaran', 'asc'),
            'riwayatKegiatan' => fn ($q) => $q->orderBy('tanggal_kegiatan', 'desc'),
            'dokumenAnak' => fn ($q) => $q->orderBy('updated_at', 'desc'),
        ]);

        $this->id_anak = $this->anak->id_anak;
    }

    public function getAnakOptionsProperty(): Collection
    {
        return MasterAnak::visibleTo()
            ->orderBy('nama_anak')
            ->get()
            ->mapWithKeys(fn (MasterAnak $item) => [
                $item->id_anak => "{$item->nama_anak} ({$item->id_anak}) - {$item->area_aa}",
            ]);
    }

    public function getDokumenTerkiniProperty(): Collection
    {
        if (! $this->anak) {
            return collect();
        }

        return $this->anak->dokumenAnak
            ->groupBy('jenis_dokumen')
            ->map(function ($group) {
                return $group->sortByDesc('updated_at')->first();
            });
    }

    public function showKegiatanDetail(int $kegiatanId): void
    {
        $kegiatan = $this->anak?->riwayatKegiatan->firstWhere('id', $kegiatanId);

        if ($kegiatan) {
            $this->selectedKegiatan = $kegiatan->toArray();
            $this->dispatch('open-modal', id: 'kegiatan-detail-modal');
        }
    }

    public function canEdit(): bool
    {
        if (! $this->anak || ! auth()->check()) {
            return false;
        }

        $user = auth()->user();

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPic()) {
            return $this->anak->area_aa === $user->area_aa;
        }

        return false;
    }
}

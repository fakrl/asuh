<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\User;
use App\Support\DriveLink;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\WithPagination;
use UnitEnum;

class ProfilAnak extends Page
{
    use WithPagination;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected string $view = 'filament.pages.profil-anak';

    protected static ?string $title = 'Profil Anak Asuh';

    protected static string|UnitEnum|null $navigationGroup = 'Data Anak';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'profil-anak/{id_anak?}';

    public ?string $id_anak = null;

    public ?MasterAnak $anak = null;

    public ?array $selectedKegiatan = null;

    public string $search = '';

    public string $areaFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAreaFilter(): void
    {
        $this->resetPage();
    }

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

    public function getAreaOptionsProperty(): Collection
    {
        return MasterAnak::visibleTo()
            ->select('area_aa')
            ->distinct()
            ->orderBy('area_aa')
            ->pluck('area_aa');
    }

    public function getAnakCardsProperty(): LengthAwarePaginator
    {
        $query = MasterAnak::visibleTo()
            ->with([
                'riwayatPendidikanTerakhir',
                'dokumenAnak' => fn ($q) => $q->where('jenis_dokumen', 'Pas Foto')->latest('updated_at'),
            ])
            ->orderBy('nama_anak');

        if (filled($this->search)) {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('nama_anak', 'like', "%{$term}%")
                    ->orWhere('id_anak', 'like', "%{$term}%");
            });
        }

        if (filled($this->areaFilter)) {
            $query->where('area_aa', $this->areaFilter);
        }

        return $query->paginate(6);
    }

    public function getPicByAreaProperty(): array
    {
        return Cache::remember('siaa:pic_by_area', now()->addMinutes(5), function () {
            return User::query()
                ->where('role', Role::Pic)
                ->where('is_active', true)
                ->whereNotNull('area_aa')
                ->get(['name', 'area_aa'])
                ->groupBy('area_aa')
                ->map(fn ($users) => $users->pluck('name')->implode(', '))
                ->toArray();
        });
    }

    public function getCanCreateProperty(): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isPic());
    }

    public function fotoUrl(?MasterAnak $anak = null): ?string
    {
        $target = $anak ?? $this->anak;
        if (! $target) {
            return null;
        }

        $pasFoto = $target->dokumenAnak
            ->where('jenis_dokumen', 'Pas Foto')
            ->sortByDesc('updated_at')
            ->first(fn ($d) => ($d->status_dokumen?->value ?? $d->status_dokumen) === 'Tersedia' && filled($d->link_dokumen));

        if (! $pasFoto) {
            return null;
        }

        if (preg_match('/(?:\/d\/|id=)([a-zA-Z0-9_-]{10,})/', $pasFoto->link_dokumen, $m)) {
            return "https://drive.google.com/thumbnail?id={$m[1]}&sz=w400";
        }

        return null;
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

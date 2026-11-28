<?php

namespace App\Filament\Pages;

use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Models\RefOption;
use App\Models\RiwayatPendidikan;
use App\Support\KenaikanKelasService;
use App\Support\TahunAjaran;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use UnitEnum;

class KenaikanTahunAjaran extends Page
{
    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen Pendidikan';

    protected static ?string $navigationLabel = 'Kenaikan Tahun Ajaran';

    protected static ?string $title = 'Wizard Kenaikan Tahun Ajaran';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.kenaikan-tahun-ajaran';

    public int $currentStep = 1;

    public string $taAsal = '';

    public string $taTujuan = '';

    public ?string $areaFilter = null;

    public array $proposals = [];

    public int $cutiDilewati = 0;

    public int $sudahAdaDiTujuan = 0;

    public array $bulkSelected = [];

    public string $bulkHasil = 'Naik Kelas';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user && in_array($user->role, [Role::Admin, Role::Pic]);
    }

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, [Role::Admin, Role::Pic])) {
            abort(403, 'Akses ditolak.');
        }

        $this->taAsal = TahunAjaran::current();
        $this->taTujuan = TahunAjaran::next($this->taAsal);

        if ($user->role === Role::Pic) {
            $this->areaFilter = $user->area_aa;
        }
    }

    public function updatedTaAsal(string $value): void
    {
        if (TahunAjaran::isValid($value)) {
            $this->taTujuan = TahunAjaran::next($value);
        }
    }

    public function getAvailableTaProperty(): array
    {
        $existing = RiwayatPendidikan::distinct()->pluck('tahun_ajaran')->toArray();
        $current = TahunAjaran::current();
        if (! in_array($current, $existing)) {
            $existing[] = $current;
        }
        rsort($existing);

        return array_combine($existing, $existing);
    }

    public function getAvailableAreasProperty(): array
    {
        return RefOption::query()
            ->where('kategori', 'area_aa')
            ->pluck('nilai', 'nilai')
            ->toArray();
    }

    public function goToStep2(): void
    {
        if (! TahunAjaran::isValid($this->taAsal)) {
            Notification::make()->title('Tahun ajaran asal tidak valid')->danger()->send();

            return;
        }

        $service = app(KenaikanKelasService::class);
        $result = $service->getProposals($this->taAsal, $this->areaFilter, Auth::user());

        $this->proposals = $result['proposals'];
        $this->cutiDilewati = $result['cuti_dilewati'];
        $this->sudahAdaDiTujuan = $result['sudah_ada_di_tujuan'];
        $this->currentStep = 2;
    }

    public function applyBulkAction(): void
    {
        if (empty($this->bulkSelected)) {
            Notification::make()->title('Pilih setidaknya satu anak untuk aksi massal')->warning()->send();

            return;
        }

        foreach ($this->bulkSelected as $index) {
            if (isset($this->proposals[$index])) {
                $this->proposals[$index]['hasil'] = $this->bulkHasil;
            }
        }

        Notification::make()->title('Aksi massal berhasil diterapkan')->success()->send();
    }

    public function selectAll(): void
    {
        $this->bulkSelected = array_keys($this->proposals);
    }

    public function deselectAll(): void
    {
        $this->bulkSelected = [];
    }

    public function goToStep3(): void
    {
        // Validasi input di step 2
        foreach ($this->proposals as $idx => $p) {
            if (empty($p['hasil'])) {
                Notification::make()->title("Anak {$p['nama']} belum memiliki pilihan hasil kenaikan")->danger()->send();

                return;
            }

            if (in_array($p['hasil'], ['Naik Kelas', 'Tinggal Kelas', 'Pindah Sekolah'])) {
                if (empty($p['sekolah_baru'])) {
                    Notification::make()->title("Anak {$p['nama']} wajib mengisi sekolah tujuan")->danger()->send();

                    return;
                }
            }

            if ($p['hasil'] === 'Putus Sekolah' && empty($p['alasan_berhenti'])) {
                Notification::make()->title("Anak {$p['nama']} berstatus Putus Sekolah, alasan berhenti wajib diisi")->danger()->send();

                return;
            }
        }

        $this->currentStep = 3;
    }

    public function backToStep1(): void
    {
        $this->currentStep = 1;
    }

    public function backToStep2(): void
    {
        $this->currentStep = 2;
    }

    public function execute(): void
    {
        $rateKey = 'wizard:' . Auth::id();
        if (RateLimiter::tooManyAttempts($rateKey, 1)) {
            $seconds = RateLimiter::availableIn($rateKey);
            Notification::make()
                ->title('Terlalu Cepat')
                ->body("Tunggu {$seconds} detik sebelum menjalankan wizard lagi.")
                ->warning()
                ->send();

            return;
        }

        RateLimiter::hit($rateKey, 60);

        $service = app(KenaikanKelasService::class);

        try {
            $res = $service->execute(
                $this->taAsal,
                $this->taTujuan,
                $this->proposals,
                Auth::id()
            );

            Notification::make()
                ->title('Kenaikan Tahun Ajaran Berhasil')
                ->body("Diproses: {$res['processed']} anak, {$res['created']} baris baru dibuat.")
                ->success()
                ->send();

            $this->redirect(Dashboard::getUrl());
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Gagal Memproses Kenaikan')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }
}

<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Support\AreaScope;
use App\Support\DriveLink;
use App\Support\MaskKk;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class MasterAnak extends Model
{
    use HasFactory, SoftDeletes, AreaScope, LogsActivity;

    protected $table = 'master_anak';

    protected $fillable = [
        'id_anak',
        'tanggal_terdaftar',
        'nama_anak',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_kk',
        'nama_ayah',
        'pekerjaan_ayah',
        'nama_ibu',
        'pekerjaan_ibu',
        'anak_ke',
        'jumlah_saudara',
        'area_aa',
        'desa_kelurahan',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'id_folder_dokumen',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terdaftar' => 'date',
            'tanggal_lahir' => 'date',
            'jenis_kelamin' => JenisKelamin::class,
            'anak_ke' => 'integer',
            'jumlah_saudara' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $props = $activity->properties ? $activity->properties->toArray() : [];

        if (isset($props['attributes']) && array_key_exists('no_kk', $props['attributes'])) {
            $props['attributes']['no_kk'] = '[diubah]';
        }

        if (isset($props['old']) && array_key_exists('no_kk', $props['old'])) {
            $props['old']['no_kk'] = '[diubah]';
        }

        $activity->properties = collect($props);
    }

    protected static function booted(): void
    {
        static::created(function (MasterAnak $anak) {
            if (empty($anak->id_anak)) {
                $anak->id_anak = 'AA-' . str_pad((string) $anak->id, 5, '0', STR_PAD_LEFT);
                $anak->saveQuietly();
            }
        });
    }

    public function setIdFolderDokumenAttribute(?string $value): void
    {
        if (blank($value)) {
            $this->attributes['id_folder_dokumen'] = null;
            return;
        }

        $extracted = DriveLink::extractFolderId($value);
        $this->attributes['id_folder_dokumen'] = $extracted ?? $value;
    }

    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->age : null;
    }

    public function getNoKkDisplayAttribute(): ?string
    {
        return MaskKk::maskForUser($this->no_kk, auth()->user(), $this->area_aa);
    }

    public function riwayatPendidikan(): HasMany
    {
        return $this->hasMany(RiwayatPendidikan::class, 'anak_id');
    }

    public function riwayatPendidikanTerakhir(): HasOne
    {
        return $this->hasOne(RiwayatPendidikan::class, 'anak_id')->latestOfMany('tahun_ajaran');
    }

    public function riwayatKegiatan(): HasMany
    {
        return $this->hasMany(RiwayatKegiatan::class, 'anak_id');
    }

    public function dokumenAnak(): HasMany
    {
        return $this->hasMany(DokumenAnak::class, 'anak_id');
    }

    public function scopeWithStatusTerkini(Builder $query): Builder
    {
        return $query->with('riwayatPendidikanTerakhir');
    }

    public function getStatusTerkiniAttribute(): string
    {
        $terakhir = $this->riwayatPendidikanTerakhir;

        if (! $terakhir) {
            return 'Belum ada riwayat';
        }

        $status = is_object($terakhir->status_program) ? $terakhir->status_program->value : (string) $terakhir->status_program;
        $tingkat = is_object($terakhir->tingkat) ? $terakhir->tingkat->value : (string) $terakhir->tingkat;
        $kelas = $terakhir->kelas;

        return "{$status} ({$tingkat} Kelas {$kelas})";
    }
}

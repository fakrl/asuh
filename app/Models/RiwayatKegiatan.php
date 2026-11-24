<?php

namespace App\Models;

use App\Support\AreaScope;
use App\Support\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RiwayatKegiatan extends Model
{
    use HasFactory, AreaScope, LogsActivity;

    protected $table = 'riwayat_kegiatan';

    protected $fillable = [
        'anak_id',
        'tanggal_kegiatan',
        'tahun_ajaran_laporan',
        'agenda',
        'bentuk_kegiatan',
        'nama_kegiatan',
        'event',
        'wilayah',
        'nominal',
        'pic',
        'periode',
        'bulan_spp',
        'tahun_ajaran_spp',
        'kondisi_terbaru_anak',
        'hasil_observasi',
        'cerita_home_visit',
        'cerita_anak',
        'cerita_orang_tua',
        'riwayat_pendidikan_id',
        'pic_input',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'nominal' => 'decimal:2',
            'bulan_spp' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty();
    }

    protected static function booted(): void
    {
        static::saving(function (RiwayatKegiatan $record) {
            if (empty($record->tahun_ajaran_laporan) && $record->tanggal_kegiatan) {
                $record->tahun_ajaran_laporan = TahunAjaran::fromDate($record->tanggal_kegiatan);
            }

            if (empty($record->pic_input) && auth()->check()) {
                $record->pic_input = auth()->id();
            }
        });
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(MasterAnak::class, 'anak_id');
    }

    public function riwayatPendidikan(): BelongsTo
    {
        return $this->belongsTo(RiwayatPendidikan::class, 'riwayat_pendidikan_id');
    }

    public function picInput(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_input');
    }
}

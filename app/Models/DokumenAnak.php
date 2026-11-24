<?php

namespace App\Models;

use App\Enums\Semester;
use App\Enums\StatusDokumen;
use App\Support\AreaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DokumenAnak extends Model
{
    use HasFactory, AreaScope, LogsActivity;

    protected $table = 'dokumen_anak';

    protected $fillable = [
        'anak_id',
        'jenis_dokumen',
        'tahun_ajaran',
        'semester',
        'tanggal_dokumen',
        'nama_file',
        'link_dokumen',
        'status_dokumen',
        'pic',
    ];

    protected function casts(): array
    {
        return [
            'status_dokumen' => StatusDokumen::class,
            'semester' => Semester::class,
            'tanggal_dokumen' => 'date',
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
        static::saving(function (DokumenAnak $record) {
            if (empty($record->pic) && auth()->check()) {
                $record->pic = auth()->user()->name;
            }
        });
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(MasterAnak::class, 'anak_id');
    }
}

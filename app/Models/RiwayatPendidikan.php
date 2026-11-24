<?php

namespace App\Models;

use App\Enums\PeristiwaPendidikan;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Support\AreaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class RiwayatPendidikan extends Model
{
    use HasFactory, AreaScope, LogsActivity;

    protected $table = 'riwayat_pendidikan';

    protected $fillable = [
        'anak_id',
        'tahun_ajaran',
        'tanggal_penetapan',
        'tingkat',
        'kelas',
        'nama_sekolah',
        'alamat_sekolah',
        'wilayah_sekolah',
        'status_program',
        'peristiwa_pendidikan',
        'alasan_berhenti',
        'catatan',
        'pic_input',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penetapan' => 'date',
            'tingkat' => Tingkat::class,
            'status_program' => StatusProgram::class,
            'peristiwa_pendidikan' => PeristiwaPendidikan::class,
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
        static::saving(function (RiwayatPendidikan $record) {
            $peristiwa = $record->peristiwa_pendidikan instanceof PeristiwaPendidikan
                ? $record->peristiwa_pendidikan->value
                : (string) $record->peristiwa_pendidikan;

            if ($peristiwa === 'Lulus') {
                $record->status_program = StatusProgram::Lulus;
            } elseif ($peristiwa === 'Putus Sekolah') {
                $record->status_program = StatusProgram::Keluar;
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

    public function picInput(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_input');
    }
}

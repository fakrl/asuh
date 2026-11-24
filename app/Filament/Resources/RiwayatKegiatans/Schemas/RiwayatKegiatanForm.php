<?php

namespace App\Filament\Resources\RiwayatKegiatans\Schemas;

use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class RiwayatKegiatanForm
{
    public static function configure(Schema $schema, bool $isRelationManager = false): Schema
    {
        $components = [];

        if (! $isRelationManager) {
            $components[] = Select::make('anak_id')
                ->label('Anak Asuh')
                ->options(fn () => MasterAnak::visibleTo()->pluck('nama_anak', 'id'))
                ->searchable()
                ->live()
                ->required();
        }

        $components = array_merge($components, [
            Section::make('Informasi Kegiatan')
                ->columns(2)
                ->schema([
                    DatePicker::make('tanggal_kegiatan')
                        ->label('Tanggal Kegiatan')
                        ->default(now()->toDateString())
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set) {
                            if (filled($state)) {
                                $set('tahun_ajaran_laporan', TahunAjaran::fromDate($state));
                            }
                        }),

                    TextInput::make('tahun_ajaran_laporan')
                        ->label('Tahun Ajaran Laporan')
                        ->placeholder('Contoh: 2026/2027')
                        ->default(fn () => TahunAjaran::current())
                        ->required()
                        ->rule(function () {
                            return function (string $attribute, $value, \Closure $fail) {
                                if (! TahunAjaran::isValid($value)) {
                                    $fail('Format tahun ajaran tidak valid. Gunakan format YYYY/YYYY.');
                                }
                            };
                        }),

                    Select::make('bentuk_kegiatan')
                        ->label('Bentuk Kegiatan')
                        ->options(fn () => RefOption::byKategori('bentuk_kegiatan')->active()->pluck('nilai', 'nilai'))
                        ->required(),

                    TextInput::make('nama_kegiatan')
                        ->label('Nama Kegiatan')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('agenda')
                        ->label('Agenda')
                        ->maxLength(255),

                    TextInput::make('event')
                        ->label('Event')
                        ->maxLength(255),

                    TextInput::make('wilayah')
                        ->label('Wilayah')
                        ->maxLength(255),

                    TextInput::make('pic')
                        ->label('Penanggung Jawab (PIC)')
                        ->maxLength(255),

                    Select::make('riwayat_pendidikan_id')
                        ->label('Kaitkan Riwayat Pendidikan (Opsional)')
                        ->options(function (Get $get, ?\Illuminate\Database\Eloquent\Model $record) use ($isRelationManager) {
                            $anakId = $isRelationManager ? ($record?->anak_id ?? request()->route('record')) : $get('anak_id');
                            if (! $anakId) {
                                return [];
                            }
                            return RiwayatPendidikan::where('anak_id', $anakId)
                                ->get()
                                ->mapWithKeys(fn ($rp) => [$rp->id => "TA {$rp->tahun_ajaran} - {$rp->tingkat->value} Kelas {$rp->kelas} ({$rp->nama_sekolah})"]);
                        })
                        ->rule(function (Get $get, ?\Illuminate\Database\Eloquent\Model $record) use ($isRelationManager) {
                            return function (string $attribute, $value, \Closure $fail) use ($get, $record, $isRelationManager) {
                                if (blank($value)) {
                                    return;
                                }
                                $anakId = $isRelationManager ? ($record?->anak_id ?? request()->route('record')) : $get('anak_id');
                                $exists = RiwayatPendidikan::where('id', $value)
                                    ->where('anak_id', $anakId)
                                    ->exists();
                                if (! $exists) {
                                    $fail('Riwayat pendidikan yang dipilih harus milik anak asuh yang bersangkutan.');
                                }
                            };
                        })
                        ->searchable(),
                ]),

            Section::make('Pelaporan SPP (opsional)')
                ->collapsed()
                ->columns(2)
                ->schema([
                    TextInput::make('nominal')
                        ->label('Nominal (Rp)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('Rp'),

                    TextInput::make('periode')
                        ->label('Periode')
                        ->maxLength(255),

                    TextInput::make('bulan_spp')
                        ->label('Bulan SPP (1 - 12)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->validationMessages([
                            'min_value' => 'Bulan SPP harus antara 1 sampai 12.',
                            'max_value' => 'Bulan SPP harus antara 1 sampai 12.',
                        ]),

                    TextInput::make('tahun_ajaran_spp')
                        ->label('Tahun Ajaran SPP')
                        ->placeholder('Contoh: 2026/2027')
                        ->rule(function () {
                            return function (string $attribute, $value, \Closure $fail) {
                                if (filled($value) && ! TahunAjaran::isValid($value)) {
                                    $fail('Format tahun ajaran SPP tidak valid (YYYY/YYYY).');
                                }
                            };
                        }),
                ]),

            Section::make('Cerita, Hasil Observasi & Catatan')
                ->schema([
                    Textarea::make('kondisi_terbaru_anak')
                        ->label('Kondisi Terbaru Anak')
                        ->rows(3),

                    Textarea::make('hasil_observasi')
                        ->label('Hasil Observasi')
                        ->rows(3),

                    Textarea::make('cerita_home_visit')
                        ->label('Cerita Home Visit')
                        ->rows(3),

                    Textarea::make('cerita_anak')
                        ->label('Cerita Anak')
                        ->rows(3),

                    Textarea::make('cerita_orang_tua')
                        ->label('Cerita Orang Tua')
                        ->rows(3),
                ]),
        ]);

        return $schema->components($components);
    }
}

<?php

namespace App\Filament\Resources\RiwayatPendidikans\Schemas;

use App\Enums\PeristiwaPendidikan;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Support\TahunAjaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class RiwayatPendidikanForm
{
    public static function configure(Schema $schema, bool $isRelationManager = false): Schema
    {
        $components = [];

        if (! $isRelationManager) {
            $components[] = Select::make('anak_id')
                ->label('Anak Asuh')
                ->options(fn () => MasterAnak::visibleTo()->pluck('nama_anak', 'id'))
                ->searchable()
                ->required();
        }

        $components = array_merge($components, [
            TextInput::make('tahun_ajaran')
                ->label('Tahun Ajaran')
                ->placeholder('Contoh: 2026/2027')
                ->default(fn () => TahunAjaran::current())
                ->required()
                ->rule(function () {
                    return function (string $attribute, $value, \Closure $fail) {
                        if (! TahunAjaran::isValid($value)) {
                            $fail('Format tahun ajaran tidak valid. Gunakan format YYYY/YYYY (tahun kedua harus tahun pertama + 1).');
                        }
                    };
                })
                ->unique(
                    table: 'riwayat_pendidikan',
                    column: 'tahun_ajaran',
                    ignorable: fn (?RiwayatPendidikan $record) => $record,
                    modifyRuleUsing: function (Unique $rule, Get $get, ?RiwayatPendidikan $record) use ($isRelationManager) {
                        $anakId = $isRelationManager ? ($record?->anak_id ?? request()->route('record')) : $get('anak_id');
                        return $rule->where('anak_id', $anakId);
                    }
                )
                ->validationMessages([
                    'unique' => 'Tahun ajaran ini sudah tercatat untuk anak asuh tersebut.',
                ]),

            DatePicker::make('tanggal_penetapan')
                ->label('Tanggal Penetapan')
                ->default(now()->toDateString())
                ->required(),

            Select::make('tingkat')
                ->label('Tingkat Pendidikan')
                ->options([
                    Tingkat::SD->value => 'SD',
                    Tingkat::SMP->value => 'SMP',
                    Tingkat::SMA->value => 'SMA',
                    Tingkat::SMK->value => 'SMK',
                    Tingkat::Lainnya->value => 'Lainnya',
                ])
                ->required(),

            TextInput::make('kelas')
                ->label('Kelas')
                ->placeholder('Contoh: 1, 7, 10')
                ->required()
                ->maxLength(10),

            TextInput::make('nama_sekolah')
                ->label('Nama Sekolah')
                ->required()
                ->maxLength(150),

            TextInput::make('alamat_sekolah')
                ->label('Alamat Sekolah')
                ->maxLength(255),

            TextInput::make('wilayah_sekolah')
                ->label('Wilayah Sekolah')
                ->maxLength(255),

            Select::make('status_program')
                ->label('Status Program')
                ->options([
                    StatusProgram::Aktif->value => 'Aktif',
                    StatusProgram::Lulus->value => 'Lulus',
                    StatusProgram::Keluar->value => 'Keluar',
                    StatusProgram::Cuti->value => 'Cuti',
                ])
                ->default(StatusProgram::Aktif->value)
                ->required()
                ->live(),

            Select::make('peristiwa_pendidikan')
                ->label('Peristiwa Pendidikan (Hasil Akhir TA)')
                ->placeholder('Pilih jika TA sudah berakhir')
                ->options([
                    PeristiwaPendidikan::NaikKelas->value => 'Naik Kelas',
                    PeristiwaPendidikan::TinggalKelas->value => 'Tinggal Kelas',
                    PeristiwaPendidikan::PindahSekolah->value => 'Pindah Sekolah',
                    PeristiwaPendidikan::Lulus->value => 'Lulus',
                    PeristiwaPendidikan::PutusSekolah->value => 'Putus Sekolah',
                ])
                ->live()
                ->afterStateUpdated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) {
                    if ($state === PeristiwaPendidikan::Lulus->value || $state === 'Lulus') {
                        $set('status_program', StatusProgram::Lulus->value);
                    } elseif ($state === PeristiwaPendidikan::PutusSekolah->value || $state === 'Putus Sekolah') {
                        $set('status_program', StatusProgram::Keluar->value);
                    }
                }),

            Textarea::make('alasan_berhenti')
                ->label('Alasan Berhenti / Keluar')
                ->required(fn (Get $get): bool => 
                    $get('status_program') === StatusProgram::Keluar->value || 
                    $get('status_program') === 'Keluar' || 
                    $get('peristiwa_pendidikan') === PeristiwaPendidikan::PutusSekolah->value || 
                    $get('peristiwa_pendidikan') === 'Putus Sekolah'
                )
                ->visible(fn (Get $get): bool => 
                    $get('status_program') === StatusProgram::Keluar->value || 
                    $get('status_program') === 'Keluar' || 
                    $get('peristiwa_pendidikan') === PeristiwaPendidikan::PutusSekolah->value || 
                    $get('peristiwa_pendidikan') === 'Putus Sekolah'
                )
                ->validationMessages([
                    'required' => 'Alasan berhenti wajib diisi jika status program Keluar atau Putus Sekolah.',
                ])
                ->rows(3),

            Textarea::make('catatan')
                ->label('Catatan')
                ->rows(3),
        ]);

        return $schema->components($components);
    }
}

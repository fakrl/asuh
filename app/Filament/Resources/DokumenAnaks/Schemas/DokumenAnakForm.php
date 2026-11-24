<?php

namespace App\Filament\Resources\DokumenAnaks\Schemas;

use App\Enums\Semester;
use App\Enums\StatusDokumen;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Support\DriveLink;
use App\Support\TahunAjaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DokumenAnakForm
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
            Select::make('jenis_dokumen')
                ->label('Jenis Dokumen')
                ->options(fn () => RefOption::byKategori('jenis_dokumen')->active()->pluck('nilai', 'nilai'))
                ->required(),

            Select::make('status_dokumen')
                ->label('Status Dokumen')
                ->options([
                    StatusDokumen::Tersedia->value => 'Tersedia',
                    StatusDokumen::BelumTersedia->value => 'Belum tersedia',
                    StatusDokumen::PerluDiperbarui->value => 'Perlu diperbarui',
                ])
                ->default(StatusDokumen::BelumTersedia->value)
                ->required()
                ->live(),

            TextInput::make('link_dokumen')
                ->label('Tautan Dokumen (Google Drive / Docs)')
                ->placeholder('https://drive.google.com/file/d/...')
                ->maxLength(500)
                ->required(fn (Get $get): bool => $get('status_dokumen') === StatusDokumen::Tersedia->value || $get('status_dokumen') === 'Tersedia')
                ->rules([
                    function () {
                        return function (string $attribute, $value, \Closure $fail) {
                            if (blank($value)) {
                                return;
                            }
                            if (! DriveLink::isValidDriveUrl($value)) {
                                $fail('Tautan dokumen wajib berupa tautan Google Drive atau Google Docs yang valid (host drive.google.com atau docs.google.com).');
                            }
                        };
                    },
                ])
                ->validationMessages([
                    'required' => 'Tautan dokumen wajib diisi jika status dokumen Tersedia.',
                ]),

            TextInput::make('tahun_ajaran')
                ->label('Tahun Ajaran')
                ->placeholder('Contoh: 2026/2027')
                ->rule(function () {
                    return function (string $attribute, $value, \Closure $fail) {
                        if (filled($value) && ! TahunAjaran::isValid($value)) {
                            $fail('Format tahun ajaran tidak valid (YYYY/YYYY).');
                        }
                    };
                }),

            Select::make('semester')
                ->label('Semester')
                ->options([
                    Semester::Ganjil->value => 'Ganjil',
                    Semester::Genap->value => 'Genap',
                ]),

            DatePicker::make('tanggal_dokumen')
                ->label('Tanggal Dokumen'),

            TextInput::make('nama_file')
                ->label('Nama File / Keterangan')
                ->maxLength(255),

            TextInput::make('pic')
                ->label('PIC Pengunggah')
                ->default(fn () => auth()->user()?->name)
                ->maxLength(255),
        ]);

        return $schema->components($components);
    }
}

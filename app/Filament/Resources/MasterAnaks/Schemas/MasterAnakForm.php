<?php

namespace App\Filament\Resources\MasterAnaks\Schemas;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\User;
use App\Support\DriveLink;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class MasterAnakForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = auth()->user();
        $isPic = $user?->isPic();
        $isViewer = $user?->isViewer();

        return $schema
            ->components([
                Section::make('Identitas Anak')
                    ->columns(2)
                    ->schema([
                        TextInput::make('id_anak')
                            ->label('ID Anak')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (?MasterAnak $record) => filled($record?->id_anak)),

                        TextInput::make('nama_anak')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(150),

                        Select::make('jenis_kelamin')
                            ->label('Jenis Kelamin')
                            ->options([
                                JenisKelamin::LakiLaki->value => 'Laki-laki',
                                JenisKelamin::Perempuan->value => 'Perempuan',
                            ])
                            ->required(),

                        TextInput::make('tempat_lahir')
                            ->label('Tempat Lahir')
                            ->required()
                            ->maxLength(100),

                        DatePicker::make('tanggal_lahir')
                            ->label('Tanggal Lahir')
                            ->required()
                            ->maxDate(now())
                            ->before('tanggal_terdaftar')
                            ->validationMessages([
                                'before' => 'Tanggal lahir harus lebih awal dari tanggal terdaftar.',
                            ]),

                        DatePicker::make('tanggal_terdaftar')
                            ->label('Tanggal Terdaftar')
                            ->required()
                            ->default(now()->toDateString())
                            ->maxDate(now())
                            ->after('tanggal_lahir')
                            ->validationMessages([
                                'after' => 'Tanggal terdaftar harus setelah tanggal lahir.',
                                'max_date' => 'Tanggal terdaftar tidak boleh di masa depan.',
                            ]),
                    ]),

                Section::make('Data Keluarga')
                    ->columns(2)
                    ->schema([
                        TextInput::make('no_kk')
                            ->label('Nomor Kartu Keluarga (KK)')
                            ->maxLength(16)
                            ->rule('digits:16')
                            ->helperText('16 digit angka. Akan ditampilkan sebagian untuk Viewer.')
                            ->hidden(fn () => $isViewer)
                            ->validationMessages([
                                'digits' => 'Nomor KK harus tepat 16 digit angka.',
                            ]),

                        TextInput::make('nama_ayah')
                            ->label('Nama Ayah')
                            ->maxLength(255),

                        TextInput::make('pekerjaan_ayah')
                            ->label('Pekerjaan Ayah')
                            ->maxLength(255),

                        TextInput::make('nama_ibu')
                            ->label('Nama Ibu')
                            ->maxLength(255),

                        TextInput::make('pekerjaan_ibu')
                            ->label('Pekerjaan Ibu')
                            ->maxLength(255),

                        TextInput::make('anak_ke')
                            ->label('Anak ke-')
                            ->numeric()
                            ->minValue(1),

                        TextInput::make('jumlah_saudara')
                            ->label('Jumlah Saudara')
                            ->numeric()
                            ->minValue(0),
                    ]),

                Section::make('Domisili & Area')
                    ->columns(2)
                    ->schema([
                        Select::make('area_aa')
                            ->label('Area AA (PIC Penanggung Jawab)')
                            ->options(function () {
                                $pics = User::query()
                                    ->where('role', Role::Pic)
                                    ->where('is_active', true)
                                    ->whereNotNull('area_aa')
                                    ->get(['name', 'area_aa'])
                                    ->groupBy('area_aa')
                                    ->map(fn ($u) => $u->pluck('name')->implode(', '));

                                return RefOption::byKategori('area_aa')
                                    ->active()
                                    ->pluck('nilai', 'nilai')
                                    ->map(fn ($area) => isset($pics[$area]) ? "{$area} — PIC: {$pics[$area]}" : "{$area} — (Belum ada PIC aktif)");
                            })
                            ->helperText('Setiap anak terhubung langsung ke PIC pada area yang dipilih.')
                            ->default(fn () => $isPic ? $user->area_aa : null)
                            ->disabled(fn () => $isPic)
                            ->dehydrated()
                            ->required()
                            ->rule(
                                Rule::exists('ref_options', 'nilai')
                                    ->where('kategori', 'area_aa')
                                    ->where('is_active', true)
                            ),

                        TextInput::make('desa_kelurahan')
                            ->label('Desa / Kelurahan')
                            ->maxLength(255),

                        TextInput::make('kecamatan')
                            ->label('Kecamatan')
                            ->maxLength(255),

                        TextInput::make('kabupaten_kota')
                            ->label('Kabupaten / Kota')
                            ->maxLength(255),

                        TextInput::make('provinsi')
                            ->label('Provinsi')
                            ->maxLength(255),
                    ]),

                Section::make('Administrasi')
                    ->schema([
                        TextInput::make('id_folder_dokumen')
                            ->label('Tautan / ID Folder Google Drive')
                            ->helperText('Masukkan URL folder Google Drive atau ID folder-nya langsung.')
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail) {
                                        if (blank($value)) {
                                            return;
                                        }
                                        $id = DriveLink::extractFolderId($value);
                                        if (! $id) {
                                            $fail('Folder harus berupa URL Google Drive yang valid atau ID folder yang benar.');
                                        }
                                    };
                                },
                            ]),

                        Textarea::make('catatan')
                            ->label('Catatan Tambahan')
                            ->rows(3),
                    ]),
            ]);
    }
}

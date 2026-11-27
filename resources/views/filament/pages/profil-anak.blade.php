<x-filament-panels::page>
    <!-- Pencarian Anak Asuh -->
    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow border border-gray-200 dark:border-gray-700">
        <label for="select-anak" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            Cari & Pilih Anak Asuh:
        </label>
        <select
            id="select-anak"
            wire:model.live="id_anak"
            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500"
        >
            <option value="">-- Pilih Anak Asuh --</option>
            @foreach($this->anakOptions as $id => $label)
                <option value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    @if($anak)
        @php
            $parts = preg_split('/\s+/', trim($anak->nama_anak ?? ''));
            $initials = strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
            $terakhir = $anak->riwayatPendidikan->sortByDesc('tahun_ajaran')->first();
            $statusLabel = $terakhir
                ? (is_object($terakhir->status_program) ? $terakhir->status_program->value : (string) $terakhir->status_program)
                : 'Belum ada riwayat';
            $ringkasPendidikan = $terakhir
                ? (is_object($terakhir->tingkat) ? $terakhir->tingkat->value : $terakhir->tingkat) . " Kelas {$terakhir->kelas} · TA {$terakhir->tahun_ajaran}"
                : 'Belum ada riwayat pendidikan';
        @endphp

        <!-- Hero Card Profil & Aksi Edit -->
        <div class="profil-hero">
            <div class="profil-hero-identity">
                <div class="profil-avatar" aria-hidden="true">{{ $initials }}</div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-xs font-bold tracking-wider uppercase text-gray-500 dark:text-gray-400">
                            {{ $anak->id_anak }}
                        </span>
                        <x-status-badge :status="$statusLabel" />
                    </div>
                    <h2 class="siaa-serif text-2xl md:text-3xl font-extrabold text-gray-900 dark:text-white mt-1 truncate">
                        {{ $anak->nama_anak }}
                    </h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        Area: <strong>{{ $anak->area_aa }}</strong> &middot; {{ $ringkasPendidikan }}
                    </p>
                </div>
            </div>

            @if($this->canEdit())
                <a
                    href="{{ \App\Filament\Resources\MasterAnaks\MasterAnakResource::getUrl('edit', ['record' => $anak]) }}"
                    class="inline-flex items-center px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-full shadow-sm transition"
                >
                    Edit Data Anak
                </a>
            @endif
        </div>

        <!-- 1. Identitas Anak -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white border-b pb-2 mb-4">1. Identitas Anak</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Nama Lengkap:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $anak->nama_anak }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">ID Anak:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $anak->id_anak }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Jenis Kelamin:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $anak->jenis_kelamin?->value ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Tempat, Tanggal Lahir:</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ $anak->tempat_lahir }}, {{ $anak->tanggal_lahir?->format('d/m/Y') }} ({{ $anak->usia }} tahun)
                    </span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Nomor Kartu Keluarga:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $anak->no_kk_display ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Area AA:</span>
                    <span class="font-medium text-gray-900 dark:text-white">{{ $anak->area_aa }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Nama Ayah / Ibu:</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ $anak->nama_ayah ?? '-' }} / {{ $anak->nama_ibu ?? '-' }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Anak ke / Jumlah Saudara:</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ $anak->anak_ke ?? '-' }} dari {{ $anak->jumlah_saudara !== null ? $anak->jumlah_saudara + 1 : '-' }} bersaudara
                    </span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block">Alamat Domisili:</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                        {{ implode(', ', array_filter([$anak->desa_kelurahan, $anak->kecamatan, $anak->kabupaten_kota, $anak->provinsi])) ?: '-' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- 2. Pendidikan Terkini -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white border-b pb-2 mb-4">2. Pendidikan Terkini</h3>
            @php $terakhir = $anak->riwayatPendidikanTerakhir; @endphp
            @if($terakhir)
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Tahun Ajaran:</span>
                        <span class="font-semibold text-gray-900 dark:text-white">{{ $terakhir->tahun_ajaran }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Tingkat & Kelas:</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ $terakhir->tingkat?->value }} Kelas {{ $terakhir->kelas }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Nama Sekolah:</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ $terakhir->nama_sekolah }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Status Program:</span>
                        <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $terakhir->status_program?->value === 'Aktif' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                            {{ $terakhir->status_program?->value }}
                        </span>
                    </div>
                </div>
            @else
                <p class="text-sm italic text-gray-500 dark:text-gray-400">Belum ada riwayat pendidikan</p>
            @endif
        </div>

        <!-- 3. Riwayat Pendidikan -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white border-b pb-2 mb-4">3. Riwayat Pendidikan (Kronologis)</h3>
            @if($anak->riwayatPendidikan->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b text-gray-500 dark:text-gray-400">
                                <th class="py-2">Tahun Ajaran</th>
                                <th class="py-2">Tingkat & Kelas</th>
                                <th class="py-2">Sekolah</th>
                                <th class="py-2">Status Program</th>
                                <th class="py-2">Peristiwa Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($anak->riwayatPendidikan as $rp)
                                <tr>
                                    <td class="py-2 font-medium">{{ $rp->tahun_ajaran }}</td>
                                    <td class="py-2">{{ $rp->tingkat?->value }} Kelas {{ $rp->kelas }}</td>
                                    <td class="py-2">{{ $rp->nama_sekolah }}</td>
                                    <td class="py-2">
                                        <span class="px-2 py-0.5 text-xs rounded-full {{ $rp->status_program?->value === 'Aktif' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                            {{ $rp->status_program?->value }}
                                        </span>
                                    </td>
                                    <td class="py-2">{{ $rp->peristiwa_pendidikan?->value ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm italic text-gray-500 dark:text-gray-400">Belum ada riwayat pendidikan yang tercatat.</p>
            @endif
        </div>

        <!-- 4. Riwayat Kegiatan -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white border-b pb-2 mb-4">4. Riwayat Kegiatan & Observasi</h3>
            @if($anak->riwayatKegiatan->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b text-gray-500 dark:text-gray-400">
                                <th class="py-2">Tanggal</th>
                                <th class="py-2">Bentuk Kegiatan</th>
                                <th class="py-2">Nama Kegiatan</th>
                                <th class="py-2">PIC</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($anak->riwayatKegiatan as $rk)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer" wire:click="showKegiatanDetail({{ $rk->id }})">
                                    <td class="py-2 font-medium">{{ $rk->tanggal_kegiatan?->format('d/m/Y') }}</td>
                                    <td class="py-2">
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            {{ $rk->bentuk_kegiatan }}
                                        </span>
                                    </td>
                                    <td class="py-2 font-medium text-primary-600 dark:text-primary-400">{{ $rk->nama_kegiatan }}</td>
                                    <td class="py-2">{{ $rk->pic ?? '-' }}</td>
                                    <td class="py-2">
                                        <button type="button" class="text-xs text-primary-600 underline">Lihat Cerita</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm italic text-gray-500 dark:text-gray-400">Belum ada riwayat kegiatan.</p>
            @endif
        </div>

        <!-- 5. Dokumen Anak -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white border-b pb-2 mb-4">5. Dokumen & Berkas Digital</h3>
            
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <!-- Tombol Buka Folder Drive -->
                @if(filled($anak->id_folder_dokumen))
                    <a
                        href="https://drive.google.com/drive/folders/{{ $anak->id_folder_dokumen }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
                    >
                        📁 Buka Folder Drive Anak
                    </a>
                @else
                    <button
                        type="button"
                        disabled
                        class="inline-flex items-center px-4 py-2 bg-gray-300 dark:bg-gray-700 text-gray-500 cursor-not-allowed text-sm font-semibold rounded-lg shadow-sm"
                    >
                        📁 Folder Drive Belum Diisi
                    </button>
                @endif
            </div>

            <!-- Tombol per jenis dokumen yang berstatus Tersedia -->
            <div class="mt-4">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tautan Dokumen Tersedia:</h4>
                <div class="flex flex-wrap gap-2">
                    @forelse($this->dokumenTerkini as $jenis => $dok)
                        @if($dok->status_dokumen?->value === 'Tersedia' && filled($dok->link_dokumen))
                            <a
                                href="{{ $dok->link_dokumen }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-700 hover:bg-blue-100 rounded-lg text-xs font-semibold transition"
                            >
                                📄 {{ $jenis }} ({{ $dok->tahun_ajaran ?? 'Terbaru' }}) ↗
                            </a>
                        @endif
                    @empty
                        <p class="text-xs text-gray-500 italic">Belum ada dokumen yang berstatus Tersedia.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Modal Detail Cerita Kegiatan -->
        <x-filament::modal id="kegiatan-detail-modal" width="2xl">
            <x-slot name="heading">
                Detail Kegiatan: {{ $selectedKegiatan['nama_kegiatan'] ?? '' }}
            </x-slot>

            @if($selectedKegiatan)
                <div class="space-y-4 text-sm">
                    <div class="grid grid-cols-2 gap-2 pb-3 border-b text-xs text-gray-500">
                        <div>Tanggal: <span class="font-semibold text-gray-900 dark:text-white">{{ $selectedKegiatan['tanggal_kegiatan'] ?? '-' }}</span></div>
                        <div>Bentuk: <span class="font-semibold text-gray-900 dark:text-white">{{ $selectedKegiatan['bentuk_kegiatan'] ?? '-' }}</span></div>
                        <div>Wilayah: <span class="font-semibold text-gray-900 dark:text-white">{{ $selectedKegiatan['wilayah'] ?? '-' }}</span></div>
                        <div>PIC: <span class="font-semibold text-gray-900 dark:text-white">{{ $selectedKegiatan['pic'] ?? '-' }}</span></div>
                    </div>

                    @if(!empty($selectedKegiatan['kondisi_terbaru_anak']))
                        <div>
                            <h5 class="font-semibold text-gray-900 dark:text-white">Kondisi Terbaru Anak:</h5>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line mt-1">{{ $selectedKegiatan['kondisi_terbaru_anak'] }}</p>
                        </div>
                    @endif

                    @if(!empty($selectedKegiatan['hasil_observasi']))
                        <div>
                            <h5 class="font-semibold text-gray-900 dark:text-white">Hasil Observasi:</h5>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line mt-1">{{ $selectedKegiatan['hasil_observasi'] }}</p>
                        </div>
                    @endif

                    @if(!empty($selectedKegiatan['cerita_home_visit']))
                        <div>
                            <h5 class="font-semibold text-gray-900 dark:text-white">Cerita Home Visit:</h5>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line mt-1">{{ $selectedKegiatan['cerita_home_visit'] }}</p>
                        </div>
                    @endif

                    @if(!empty($selectedKegiatan['cerita_anak']))
                        <div>
                            <h5 class="font-semibold text-gray-900 dark:text-white">Cerita Anak:</h5>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line mt-1">{{ $selectedKegiatan['cerita_anak'] }}</p>
                        </div>
                    @endif

                    @if(!empty($selectedKegiatan['cerita_orang_tua']))
                        <div>
                            <h5 class="font-semibold text-gray-900 dark:text-white">Cerita Orang Tua:</h5>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line mt-1">{{ $selectedKegiatan['cerita_orang_tua'] }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </x-filament::modal>
    @else
        <div class="text-center py-12 bg-white dark:bg-gray-800 rounded-xl shadow border border-gray-200 dark:border-gray-700">
            <p class="text-gray-500 dark:text-gray-400">Silakan pilih anak asuh di atas untuk melihat profil lengkap.</p>
        </div>
    @endif
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Stepper Indicator --}}
        <div class="flex items-center justify-between border-b pb-4">
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold {{ $currentStep >= 1 ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-700' }}">1</span>
                    <span class="font-medium {{ $currentStep >= 1 ? 'text-primary-700 dark:text-primary-400' : 'text-gray-500' }}">Parameter</span>
                </div>
                <span>&rarr;</span>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold {{ $currentStep >= 2 ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-700' }}">2</span>
                    <span class="font-medium {{ $currentStep >= 2 ? 'text-primary-700 dark:text-primary-400' : 'text-gray-500' }}">Usulan Per Anak</span>
                </div>
                <span>&rarr;</span>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold {{ $currentStep >= 3 ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-700' }}">3</span>
                    <span class="font-medium {{ $currentStep >= 3 ? 'text-primary-700 dark:text-primary-400' : 'text-gray-500' }}">Konfirmasi</span>
                </div>
            </div>
        </div>

        {{-- STEP 1: PARAMETER --}}
        @if ($currentStep === 1)
            <div class="p-6 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="text-lg font-semibold">Langkah 1: Tentukan Tahun Ajaran</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Tahun Ajaran Asal</label>
                        <select wire:model.live="taAsal" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                            @foreach ($this->availableTa as $ta)
                                <option value="{{ $ta }}">{{ $ta }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Tahun Ajaran Tujuan (Otomatis)</label>
                        <input type="text" wire:model="taTujuan" readonly class="w-full rounded-lg bg-gray-100 dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-sm cursor-not-allowed">
                    </div>

                    @if (auth()->user()->role === \App\Enums\Role::Admin)
                        <div>
                            <label class="block text-sm font-medium mb-1">Filter Area (Opsional)</label>
                            <select wire:model="areaFilter" class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
                                <option value="">-- Semua Area --</option>
                                @foreach ($this->availableAreas as $area)
                                    <option value="{{ $area }}">{{ $area }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="block text-sm font-medium mb-1">Area Anda</label>
                            <input type="text" value="{{ auth()->user()->area_aa }}" readonly class="w-full rounded-lg bg-gray-100 dark:bg-gray-800 border-gray-300 dark:border-gray-700 text-sm cursor-not-allowed">
                        </div>
                    @endif
                </div>

                <div class="pt-4 flex justify-end">
                    <x-filament::button wire:click="goToStep2">
                        Lanjut ke Usulan &rarr;
                    </x-filament::button>
                </div>
            </div>
        @endif

        {{-- STEP 2: USULAN PER ANAK --}}
        @if ($currentStep === 2)
            <div class="space-y-4">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-2 p-4 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-sm text-blue-900 dark:text-blue-200">
                    <div>
                        Transisi: <strong>{{ $taAsal }}</strong> &rarr; <strong>{{ $taTujuan }}</strong>.
                        Total calon: <strong>{{ count($proposals) }}</strong> anak.
                        @if ($cutiDilewati > 0)
                            <span class="ml-2 px-2 py-0.5 bg-yellow-200 text-yellow-900 rounded font-medium">dilewati: {{ $cutiDilewati }} cuti</span>
                        @endif
                        @if ($sudahAdaDiTujuan > 0)
                            <span class="ml-2 px-2 py-0.5 bg-gray-200 text-gray-800 rounded font-medium">dilewati: {{ $sudahAdaDiTujuan }} sudah ada di TA tujuan</span>
                        @endif
                    </div>
                    <div class="flex items-center space-x-2">
                        <x-filament::button size="xs" color="gray" wire:click="selectAll">Pilih Semua</x-filament::button>
                        <x-filament::button size="xs" color="gray" wire:click="deselectAll">Batal Pilih</x-filament::button>
                    </div>
                </div>

                {{-- Bulk Action Bar --}}
                <div class="p-3 bg-gray-50 dark:bg-gray-800 rounded-lg flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-xs text-gray-600 dark:text-gray-400">Terpilih: {{ count($bulkSelected) }} anak</span>
                        <select wire:model="bulkHasil" class="text-xs rounded border-gray-300 dark:bg-gray-700">
                            <option value="Naik Kelas">Naik Kelas</option>
                            <option value="Tinggal Kelas">Tinggal Kelas</option>
                            <option value="Pindah Sekolah">Pindah Sekolah</option>
                            <option value="Lulus">Lulus</option>
                            <option value="Putus Sekolah">Putus Sekolah</option>
                        </select>
                        <x-filament::button size="xs" wire:click="applyBulkAction">Terapkan Massal</x-filament::button>
                    </div>
                </div>

                {{-- Table Proposals --}}
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg bg-white dark:bg-gray-900">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="p-2 w-8"><input type="checkbox" wire:click="selectAll" /></th>
                                <th class="p-2">ID / Nama Anak</th>
                                <th class="p-2">Area</th>
                                <th class="p-2">Pendidikan Asal</th>
                                <th class="p-2">Hasil Usulan</th>
                                <th class="p-2">Pendidikan Baru (Tingkat / Kelas / Sekolah)</th>
                                <th class="p-2">Alasan Berhenti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($proposals as $idx => $prop)
                                <tr>
                                    <td class="p-2">
                                        <input type="checkbox" wire:model="bulkSelected" value="{{ $idx }}" />
                                    </td>
                                    <td class="p-2 font-medium">
                                        <div>{{ $prop['id_anak'] }}</div>
                                        <div class="text-gray-500">{{ $prop['nama'] }}</div>
                                    </td>
                                    <td class="p-2">{{ $prop['area_aa'] }}</td>
                                    <td class="p-2">
                                        {{ $prop['tingkat_asal'] }} Kls {{ $prop['kelas_asal'] }}<br>
                                        <span class="text-gray-400">{{ $prop['sekolah_asal'] }}</span>
                                    </td>
                                    <td class="p-2">
                                        <select wire:model.live="proposals.{{ $idx }}.hasil" class="text-xs rounded border-gray-300 dark:bg-gray-800">
                                            <option value="">-- Pilih --</option>
                                            <option value="Naik Kelas">Naik Kelas</option>
                                            <option value="Tinggal Kelas">Tinggal Kelas</option>
                                            <option value="Pindah Sekolah">Pindah Sekolah</option>
                                            <option value="Lulus">Lulus</option>
                                            <option value="Putus Sekolah">Putus Sekolah</option>
                                        </select>
                                    </td>
                                    <td class="p-2 space-y-1">
                                        @if (in_array($prop['hasil'] ?? '', ['Naik Kelas', 'Tinggal Kelas', 'Pindah Sekolah']))
                                            <div class="flex items-center space-x-1">
                                                <select wire:model="proposals.{{ $idx }}.tingkat_baru" class="text-xs rounded border-gray-300 dark:bg-gray-800">
                                                    <option value="SD">SD</option>
                                                    <option value="SMP">SMP</option>
                                                    <option value="SMA">SMA</option>
                                                    <option value="SMK">SMK</option>
                                                    <option value="Lainnya">Lainnya</option>
                                                </select>
                                                <input type="number" wire:model="proposals.{{ $idx }}.kelas_baru" class="text-xs w-14 rounded border-gray-300 dark:bg-gray-800" placeholder="Kls">
                                            </div>
                                            <input type="text" wire:model="proposals.{{ $idx }}.sekolah_baru" class="text-xs w-full rounded border-gray-300 dark:bg-gray-800" placeholder="Nama sekolah tujuan">
                                        @else
                                            <span class="text-gray-400 italic">Tidak dibuat baris baru</span>
                                        @endif
                                    </td>
                                    <td class="p-2">
                                        @if (($prop['hasil'] ?? '') === 'Putus Sekolah')
                                            <input type="text" wire:model="proposals.{{ $idx }}.alasan_berhenti" class="text-xs w-full rounded border-gray-300 dark:bg-gray-800" placeholder="Wajib diisi">
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-4 text-center text-gray-500">Tidak ada anak yang memenuhi syarat kenaikan pada tahun ajaran ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-between pt-4">
                    <x-filament::button color="gray" wire:click="backToStep1">&larr; Kembali</x-filament::button>
                    @if (count($proposals) > 0)
                        <x-filament::button wire:click="goToStep3">Lanjut ke Konfirmasi &rarr;</x-filament::button>
                    @endif
                </div>
            </div>
        @endif

        {{-- STEP 3: KONFIRMASI --}}
        @if ($currentStep === 3)
            <div class="p-6 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 space-y-4">
                <h3 class="text-lg font-semibold">Langkah 3: Ringkasan & Konfirmasi Eksekusi</h3>
                
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Proses ini akan memperbarui riwayat pendidikan pada <strong>{{ $taAsal }}</strong> dan menambahkan baris baru pada <strong>{{ $taTujuan }}</strong> dalam satu transaksi atomik.
                </p>

                @php
                    $rekap = [];
                    foreach ($proposals as $p) {
                        $h = $p['hasil'] ?? 'Belum ditentukan';
                        $rekap[$h] = ($rekap[$h] ?? 0) + 1;
                    }
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($rekap as $hasil => $count)
                        <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                            <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $count }} anak &rarr; {{ $hasil }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between pt-6 border-t border-gray-200 dark:border-gray-800" x-data="{ locked: false }">
                    <x-filament::button color="gray" wire:click="backToStep2">&larr; Periksa Kembali</x-filament::button>
                    <x-filament::button
                        color="success"
                        wire:click="execute"
                        wire:loading.attr="disabled"
                        x-bind:disabled="locked"
                        x-on:click="locked = true; setTimeout(() => locked = false, 3000)"
                    >
                        Konfirmasi & Eksekusi Sekarang
                    </x-filament::button>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>

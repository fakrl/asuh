<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            🔍 Pencarian Cepat Anak Asuh
        </x-slot>

        <x-slot name="description">
            Ketik minimal 2 karakter (nama atau ID anak) untuk menemukan dan membuka halaman profil anak.
        </x-slot>

        <div class="space-y-4">
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="query"
                    placeholder="Ketik nama atau ID anak (contoh: Ahmad atau AA-00001)..."
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-4 py-2.5 shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                />
            </div>

            @if(strlen(trim($query)) >= 2)
                <div class="mt-2 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden divide-y divide-gray-100 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse($this->results as $anak)
                        <a
                            href="{{ url("/admin/profil-anak/{$anak->id_anak}") }}"
                            class="flex items-center justify-between p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition group"
                        >
                            <div class="flex items-center gap-3">
                                <span class="px-2 py-0.5 text-xs font-bold rounded bg-primary-100 text-primary-800 dark:bg-primary-900 dark:text-primary-200">
                                    {{ $anak->id_anak }}
                                </span>
                                <div>
                                    <div class="font-semibold text-gray-900 dark:text-white group-hover:text-primary-600 transition">
                                        {{ $anak->nama_anak }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ $anak->area_aa }} • {{ $anak->tempat_lahir }}, {{ $anak->tanggal_lahir?->format('d/m/Y') }} ({{ $anak->usia }} th)
                                    </div>
                                </div>
                            </div>
                            <span class="text-xs text-primary-600 font-medium group-hover:translate-x-1 transition-transform">
                                Buka Profil →
                            </span>
                        </a>
                    @empty
                        <div class="p-4 text-center text-sm text-gray-500">
                            Tidak ditemukan anak asuh dengan kata kunci "{{ $query }}".
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

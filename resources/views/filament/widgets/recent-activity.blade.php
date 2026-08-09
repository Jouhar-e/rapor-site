<x-filament-widgets::widget>
    {{-- Tambahan style="height: 100%;" agar kotak memanjang ke bawah --}}
    <x-filament::section style="height: 100%;">

        {{-- ==============================
             BAGIAN HEADER
             ============================== --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
            <h3 style="font-size: 1rem; font-weight: 600; margin: 0;" class="text-gray-900 dark:text-white">
                Aktivitas Terbaru
            </h3>
        </div>

        {{-- ==============================
             BAGIAN LIST AKTIVITAS
             ============================== --}}
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">

            @forelse ($activities as $activity)
                <div style="display: flex; gap: 1rem; align-items: flex-start;">

                    {{-- Ikon Bulat Kecil --}}
                    <div style="margin-top: 0.125rem; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 9999px; flex-shrink: 0; border-width: 1px; border-style: solid;"
                        class="bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 border-gray-200 dark:border-gray-700">
                        <span
                            style="width: 16px; height: 16px; display: inline-flex; align-items: center; justify-content: center;">
                            <x-filament::icon icon="heroicon-o-bolt" class="w-4 h-4" />
                        </span>
                    </div>

                    {{-- Detail Aktivitas --}}
                    <div style="flex: 1; min-width: 0;">
                        <p style="font-size: 0.875rem; margin: 0; line-height: 1.4; word-wrap: break-word;"
                            class="text-gray-700 dark:text-gray-300">
                            {{ $activity->description ?? ($activity->event ?? ($activity->action ?? 'Melakukan aktivitas pada sistem')) }}
                        </p>
                        <span style="font-size: 0.75rem; display: block; margin-top: 0.25rem;"
                            class="text-gray-400 dark:text-gray-500">
                            {{ $activity->created_at?->diffForHumans() ?? '-' }}
                        </span>
                    </div>

                </div>
            @empty

                {{-- Jika Data Kosong --}}
                <div style="text-align: center; padding: 2rem 0; font-size: 0.875rem;"
                    class="text-gray-400 dark:text-gray-500">
                    Belum ada aktivitas yang tercatat.
                </div>
            @endforelse

        </div>

    </x-filament::section>
</x-filament-widgets::widget>

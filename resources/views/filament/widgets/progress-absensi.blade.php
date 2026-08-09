<x-filament-widgets::widget>
    <x-filament::section style="height: 100%;">

        {{-- ==============================
             BAGIAN HEADER & PERSENTASE
             ============================== --}}
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">

            <div style="display: flex; align-items: center; gap: 1rem;">
                {{-- Kotak Ikon (Warna Biru - Info) --}}
                <div style="display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; flex-shrink: 0; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                    class="bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:border-blue-800/50 dark:text-blue-400">
                    <span
                        style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                        <x-filament::icon icon="heroicon-o-clipboard-document-check" class="w-6 h-6" />
                    </span>
                </div>

                {{-- Judul --}}
                <div>
                    <h3 style="font-size: 1rem; font-weight: 600; margin: 0;" class="text-gray-900 dark:text-white">
                        Progress Absensi
                    </h3>
                    <p style="font-size: 0.875rem; margin: 0;" class="text-gray-500 dark:text-slate-400">
                        Kelengkapan data absensi
                    </p>
                </div>
            </div>

            {{-- Angka Persentase Besar --}}
            <div>
                <span style="font-size: 1.875rem; font-weight: 700;" class="text-gray-900 dark:text-white">
                    {{ $percentage }}%
                </span>
            </div>

        </div>

        {{-- ==============================
             BAGIAN PROGRESS BAR
             ============================== --}}
        <div style="margin-top: 1.5rem;">
            <div style="height: 10px; width: 100%; overflow: hidden; border-radius: 9999px; border-width: 1px; border-style: solid;"
                class="bg-gray-100 border-gray-200 dark:bg-slate-700/80 dark:border-slate-600/50">
                <div style="height: 100%; border-radius: 9999px; width: {{ $percentage }}%; transition: width 1s ease-out;"
                    class="bg-blue-500 dark:bg-blue-400"></div>
            </div>
        </div>

        {{-- ==============================
             BAGIAN RINCIAN STATUS
             ============================== --}}
        <div style="margin-top: 1.5rem; display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">

            {{-- Selesai --}}
            <div style="display: flex; flex-direction: column; padding: 0.75rem 1rem; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                class="bg-gray-50 dark:bg-slate-800/80 border-gray-200 dark:border-slate-700/60">
                <span style="font-size: 0.875rem; font-weight: 500;"
                    class="text-gray-500 dark:text-slate-400">Selesai</span>
                <span style="margin-top: 0.25rem; font-size: 1.125rem; font-weight: 700;"
                    class="text-blue-600 dark:text-blue-400">
                    {{ $completed }}
                </span>
            </div>

            {{-- Tertunda --}}
            <div style="display: flex; flex-direction: column; padding: 0.75rem 1rem; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                class="bg-gray-50 dark:bg-slate-800/80 border-gray-200 dark:border-slate-700/60">
                <span style="font-size: 0.875rem; font-weight: 500;"
                    class="text-gray-500 dark:text-slate-400">Tertunda</span>
                <span style="margin-top: 0.25rem; font-size: 1.125rem; font-weight: 700;"
                    class="text-amber-600 dark:text-amber-400">
                    {{ $pending }}
                </span>
            </div>

            {{-- Belum Mulai --}}
            <div style="display: flex; flex-direction: column; padding: 0.75rem 1rem; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                class="bg-gray-50 dark:bg-slate-800/80 border-gray-200 dark:border-slate-700/60">
                <span style="font-size: 0.875rem; font-weight: 500;" class="text-gray-500 dark:text-slate-400">Belum
                    Mulai</span>
                <span style="margin-top: 0.25rem; font-size: 1.125rem; font-weight: 700;"
                    class="text-gray-900 dark:text-white">
                    {{ $not_started }}
                </span>
            </div>

        </div>

    </x-filament::section>
</x-filament-widgets::widget>

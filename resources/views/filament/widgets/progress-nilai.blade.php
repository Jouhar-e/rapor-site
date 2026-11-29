<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="flex items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-950/50 dark:text-success-400">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">Progress Penilaian</h3>
                    <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Kelengkapan entri nilai akademik</p>
                </div>
            </div>

            <span class="shrink-0 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $percentage }}%</span>
        </div>

        <div class="mt-5 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
            <div class="h-full rounded-full bg-success-500 transition-[width] duration-700" style="width: {{ $percentage }}%"></div>
        </div>

        <div class="mt-5 grid grid-cols-3 gap-3">
            <div class="rounded-lg bg-gray-50/80 p-3.5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Selesai</p>
                <p class="mt-1 text-lg font-semibold text-success-600 dark:text-success-400">{{ $completed }}</p>
            </div>
            <div class="rounded-lg bg-gray-50/80 p-3.5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Tertunda</p>
                <p class="mt-1 text-lg font-semibold text-warning-600 dark:text-warning-400">{{ $pending }}</p>
            </div>
            <div class="rounded-lg bg-gray-50/80 p-3.5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Belum Mulai</p>
                <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $not_started }}</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

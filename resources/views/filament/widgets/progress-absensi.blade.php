<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="flex items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-rapor-surface-muted text-rapor-accent dark:bg-rapor-surface-muted dark:text-rapor-accent">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-rapor-text dark:text-rapor-text">Progress Absensi</h3>
                    <p class="mt-0.5 text-sm text-rapor-text-muted dark:text-rapor-text-muted">Kelengkapan data absensi</p>
                </div>
            </div>

            <span class="shrink-0 text-2xl font-bold tracking-tight text-rapor-text dark:text-rapor-text">{{ $percentage }}%</span>
        </div>

        <div class="mt-5 h-2 w-full overflow-hidden rounded-full bg-rapor-border dark:bg-rapor-border">
            <div class="h-full rounded-full bg-rapor-accent transition-[width] duration-700" style="width: {{ $percentage }}%"></div>
        </div>

        <div class="mt-5 grid grid-cols-3 gap-3">
            <div class="rounded-lg bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border">
                <p class="text-xs font-medium text-rapor-text-muted dark:text-rapor-text-muted">Selesai</p>
                <p class="mt-1 text-lg font-semibold text-rapor-accent dark:text-rapor-accent">{{ $completed }}</p>
            </div>
            <div class="rounded-lg bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border">
                <p class="text-xs font-medium text-rapor-text-muted dark:text-rapor-text-muted">Tertunda</p>
                <p class="mt-1 text-lg font-semibold text-rapor-text-muted dark:text-rapor-text-muted">{{ $pending }}</p>
            </div>
            <div class="rounded-lg bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border">
                <p class="text-xs font-medium text-rapor-text-muted dark:text-rapor-text-muted">Belum Mulai</p>
                <p class="mt-1 text-lg font-semibold text-rapor-text dark:text-rapor-text">{{ $not_started }}</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

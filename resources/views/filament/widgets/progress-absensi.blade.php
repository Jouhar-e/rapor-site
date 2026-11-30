<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="flex items-center justify-between gap-4 border-b border-rapor-border pb-4">
            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-rapor-accent/10 text-rapor-accent">
                    <x-filament::icon icon="heroicon-o-clipboard-document-check" class="h-6 w-6" />
                </div>
                <div class="min-w-0">
                    <h2 class="font-display text-base font-semibold tracking-tight text-rapor-ink-primary">Progress Absensi</h2>
                    <p class="mt-0.5 text-xs text-rapor-ink-secondary">Kelengkapan data absensi</p>
                </div>
            </div>

            <span class="shrink-0 font-mono text-2xl font-semibold tabular-nums text-rapor-ink-primary">{{ $percentage }}%</span>
        </div>

        <div class="mt-5 h-1.5 w-full overflow-hidden rounded-full bg-rapor-border">
            <div class="h-full rounded-full bg-rapor-accent transition-[width] duration-700" style="width: {{ $percentage }}%"></div>
        </div>

        <div class="mt-5 grid grid-cols-3 divide-x divide-rapor-border">
            <div class="px-3 first:ps-0">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Selesai</p>
                <p class="mt-1 font-mono text-lg font-semibold tabular-nums text-rapor-accent">{{ $completed }}</p>
            </div>
            <div class="px-3 text-center">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Tertunda</p>
                <p class="mt-1 font-mono text-lg font-semibold tabular-nums text-rapor-ink-primary">{{ $pending }}</p>
            </div>
            <div class="px-3 text-end last:pe-0">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Belum Mulai</p>
                <p class="mt-1 font-mono text-lg font-semibold tabular-nums text-rapor-ink-primary">{{ $not_started }}</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="mb-5 flex items-center gap-3 border-b border-rapor-border pb-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-rapor-accent/10 text-rapor-accent">
                <x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h2 class="font-display text-lg font-semibold tracking-tight text-rapor-ink-primary">Status Nilai Per Kelas</h2>
                @if ($semesterName)
                    <p class="mt-0.5 text-xs text-rapor-ink-secondary">
                        Semester:
                        <span class="font-mono font-medium tabular-nums text-rapor-ink-primary">{{ $semesterName }}</span>
                    </p>
                @endif
            </div>
        </div>

        @if ($classes->isEmpty())
            <p class="py-8 text-center text-sm text-rapor-ink-secondary">
                Tidak ada kelas aktif pada semester ini.
            </p>
        @else
            <div class="divide-y divide-rapor-border">
                @foreach ($classes as $class)
                    <div class="py-3 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                            <div class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                <span class="font-display text-sm font-semibold text-rapor-ink-primary">{{ $class['name'] }}</span>
                                @if ($class['program'])
                                    <span class="font-mono text-[11px] tabular-nums text-rapor-ink-secondary">
                                        {{ $class['program'] }}{{ $class['phase'] ? ' • '.$class['phase'] : '' }}
                                    </span>
                                @endif
                            </div>
                            <span class="font-mono text-xs font-semibold tabular-nums text-rapor-accent">
                                {{ $class['percentage'] }}%
                            </span>
                        </div>

                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-rapor-border">
                            <div class="h-full rounded-full bg-rapor-accent transition-[width] duration-700"
                                style="width: {{ $class['percentage'] }}%"></div>
                        </div>

                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 font-mono text-[11px] tabular-nums text-rapor-ink-secondary">
                            <span>{{ $class['completed'] }} Selesai</span>
                            <span>{{ $class['draft'] }} Draft</span>
                            <span>{{ $class['not_started'] }} Belum</span>
                            <span class="ms-auto text-rapor-ink-primary">{{ $class['total_learners'] }} WB</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

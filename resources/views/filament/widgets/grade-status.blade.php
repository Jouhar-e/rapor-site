<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-3 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rapor-surface-muted text-rapor-accent dark:bg-rapor-surface-muted dark:text-rapor-accent">
                <x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-rapor-text dark:text-rapor-text">Status Nilai Per Kelas</h3>
                @if ($semesterName)
                    <p class="mt-0.5 text-xs text-rapor-text-muted dark:text-rapor-text-muted">
                        Semester: <span class="font-semibold text-rapor-text dark:text-rapor-text">{{ $semesterName }}</span>
                    </p>
                @endif
            </div>
            <div class="ms-auto flex shrink-0 items-center gap-1">
                @foreach (['Semua', 'Paket B', 'Paket C'] as $option)
                    <button
                        type="button"
                        wire:click="$set('programFilter', '{{ $option }}')"
                        @class([
                            'rounded-md px-2 py-1 text-xs font-medium transition',
                            'bg-rapor-accent text-rapor-surface' => $programFilter === $option,
                            'bg-rapor-surface-muted text-rapor-text-muted hover:text-rapor-text dark:bg-rapor-surface-muted dark:text-rapor-text-muted' => $programFilter !== $option,
                        ])
                    >{{ $option }}</button>
                @endforeach
            </div>
        </div>

        @if ($classes->isEmpty())
            <x-filament::empty-state compact icon="heroicon-o-academic-cap" color="gray">
                <x-slot name="heading">Tidak ada kelas aktif pada semester ini.</x-slot>
            </x-filament::empty-state>
        @else
            <div class="rapor-scroll-thin max-h-[380px] overflow-y-auto pr-4 divide-y divide-[var(--rapor-border)]" style="scrollbar-gutter: stable;">
                @foreach ($classes as $class)
                    @php
                        $barClass = match ($class['status']) {
                            'complete' => 'bg-rapor-accent',
                            'partial' => 'bg-rapor-text-muted',
                            default => 'bg-rapor-border',
                        };
                    @endphp

                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-rapor-text dark:text-rapor-text">
                                {{ $class['name'] }}
                            </p>
                            <p class="truncate text-xs text-rapor-text-muted dark:text-rapor-text-muted">
                                {{ str($class['program'] ?? '')->before(' (') }}{{ $class['phase'] ? ' • '.$class['phase'] : '' }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <div class="h-1.5 w-24 shrink-0 overflow-hidden rounded-full bg-rapor-border dark:bg-rapor-border">
                                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $class['percentage'] }}%"></div>
                            </div>
                            <span class="w-16 text-right text-xs tabular-nums text-rapor-text-muted dark:text-rapor-text-muted">
                                {{ $class['completed'] }}/{{ $class['total_learners'] }} WB
                            </span>
                            <span class="w-9 text-right text-xs font-semibold tabular-nums text-rapor-accent dark:text-rapor-accent">
                                {{ $class['percentage'] }}%
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

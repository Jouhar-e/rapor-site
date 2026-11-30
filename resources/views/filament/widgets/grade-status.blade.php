<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="mb-5 flex items-center gap-3">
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
        </div>

        @if ($classes->isEmpty())
            <x-filament::empty-state compact icon="heroicon-o-academic-cap" color="gray">
                <x-slot name="heading">Tidak ada kelas aktif pada semester ini.</x-slot>
            </x-filament::empty-state>
        @else
            <div class="space-y-3">
                @foreach ($classes as $class)
                    @php
                        $barClass = match ($class['status']) {
                            'complete' => 'bg-rapor-accent',
                            'partial' => 'bg-rapor-text-muted',
                            default => 'bg-rapor-border',
                        };
                    @endphp

                    <div class="rounded-lg bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex min-w-0 flex-wrap items-center gap-2">
                                <x-filament::badge icon="heroicon-o-academic-cap" color="primary">
                                    {{ $class['name'] }}
                                </x-filament::badge>

                                @if ($class['program'])
                                    <x-filament::badge color="gray" size="sm">
                                        {{ $class['program'] }}{{ $class['phase'] ? ' • '.$class['phase'] : '' }}
                                    </x-filament::badge>
                                @endif
                            </div>

                            <x-filament::badge :color="$class['status_color'] ?? 'gray'" size="sm">
                                {{ $class['percentage'] }}%
                            </x-filament::badge>
                        </div>

                        <div class="h-2 w-full overflow-hidden rounded-full bg-rapor-border dark:bg-rapor-border">
                            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $class['percentage'] }}%"></div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                            <span class="font-medium text-rapor-accent dark:text-rapor-accent">{{ $class['completed'] }} Selesai</span>
                            <span class="font-medium text-rapor-text-muted dark:text-rapor-text-muted">{{ $class['draft'] }} Draft</span>
                            <span class="text-rapor-text-muted dark:text-rapor-text-muted">{{ $class['not_started'] }} Belum</span>
                            <span class="ml-auto font-medium text-rapor-text-muted dark:text-rapor-text-muted">{{ $class['total_learners'] }} WB</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

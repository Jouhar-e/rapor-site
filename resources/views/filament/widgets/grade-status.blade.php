<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="mb-5 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-950/50 dark:text-success-400">
                <x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Status Nilai Per Kelas</h3>
                @if ($semesterName)
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Semester: <span class="font-semibold text-gray-950 dark:text-white">{{ $semesterName }}</span>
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
                            'complete' => 'bg-success-500',
                            'partial' => 'bg-warning-500',
                            default => 'bg-danger-500',
                        };
                    @endphp

                    <div class="rounded-lg bg-gray-50/80 p-3.5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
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

                        <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $class['percentage'] }}%"></div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                            <span class="font-medium text-success-600 dark:text-success-400">{{ $class['completed'] }} Selesai</span>
                            <span class="font-medium text-warning-600 dark:text-warning-400">{{ $class['draft'] }} Draft</span>
                            <span class="text-gray-500 dark:text-gray-400">{{ $class['not_started'] }} Belum</span>
                            <span class="ml-auto font-medium text-gray-600 dark:text-gray-300">{{ $class['total_learners'] }} WB</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

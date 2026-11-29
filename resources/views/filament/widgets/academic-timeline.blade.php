<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full">
        <div class="mb-5 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-950/50 dark:text-warning-400">
                <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Timeline Akademik</h3>
                @if ($activeSemester)
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Semester aktif: <span class="font-semibold text-gray-950 dark:text-white">{{ $activeSemester }}</span>
                    </p>
                @endif
            </div>
        </div>

        @forelse ($timeline as $year)
            <div class="flex gap-4">
                <div class="flex w-5 shrink-0 flex-col items-center">
                    <div class="relative flex h-4 w-4 items-center justify-center">
                        @if ($year['is_active'])
                            <span class="absolute inline-flex h-3 w-3 animate-ping rounded-full bg-success-400/60"></span>
                            <span class="relative inline-flex h-3 w-3 rounded-full bg-success-500 ring-2 ring-success-200 dark:ring-success-500/30"></span>
                        @else
                            <span class="h-3 w-3 rounded-full bg-gray-300 ring-2 ring-white dark:bg-gray-600 dark:ring-white/10"></span>
                        @endif
                    </div>

                    @if (! $loop->last)
                        <div class="mt-1 w-px flex-1 bg-gray-200 dark:bg-white/10"></div>
                    @endif
                </div>

                <div class="min-w-0 flex-1 pb-4">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $year['name'] }}</span>
                        @if ($year['is_active'])
                            <x-filament::badge icon="heroicon-m-check-circle" color="success">Aktif</x-filament::badge>
                        @endif
                        @if ($year['start_date'])
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $year['start_date'] }} – {{ $year['end_date'] ?? '...' }}
                            </span>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @forelse ($year['semesters'] as $sem)
                            @php
                                $percentage = $sem['grade_percentage'];
                                $barClass = $percentage >= 100
                                    ? 'bg-success-500'
                                    : ($percentage > 0 ? 'bg-warning-500' : 'bg-danger-500');
                            @endphp

                            <div class="flex items-center gap-3 rounded-lg p-3.5"
                                @class([
                                    'bg-primary-50/80 ring-1 ring-primary-200/70 dark:bg-primary-950/50 dark:ring-primary-800/50' => $sem['is_active'],
                                    'bg-gray-50/80 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10' => ! $sem['is_active'],
                                ])>
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $sem['is_active'] ? 'bg-primary-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $sem['name'] }}</span>
                                        @if ($sem['is_active'])
                                            <x-filament::badge color="primary" size="sm">Sekarang</x-filament::badge>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <div class="h-2 w-12 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                                        <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <x-filament::badge :color="$sem['status_color'] ?? 'gray'" size="xs">
                                        {{ $percentage }}%
                                    </x-filament::badge>
                                </div>
                            </div>
                        @empty
                            <x-filament::empty-state compact color="gray" heading="Belum ada semester." />
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <x-filament::empty-state compact icon="heroicon-o-calendar" color="gray">
                <x-slot name="heading">Belum ada tahun ajaran.</x-slot>
                <x-slot name="description">Tambahkan tahun ajaran untuk melihat timeline akademik.</x-slot>
            </x-filament::empty-state>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="mb-5 flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rapor-surface-muted text-rapor-accent dark:bg-rapor-surface-muted dark:text-rapor-accent">
                <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-rapor-text dark:text-rapor-text">Timeline Akademik</h3>
                @if ($activeSemester)
                    <p class="mt-0.5 text-xs text-rapor-text-muted dark:text-rapor-text-muted">
                        Semester aktif: <span class="font-semibold text-rapor-text dark:text-rapor-text">{{ $activeSemester }}</span>
                    </p>
                @endif
            </div>
        </div>

        @forelse ($timeline as $year)
            <div class="flex gap-4">
                <div class="flex w-5 shrink-0 flex-col items-center">
                    <div class="relative flex h-4 w-4 shrink-0 items-center justify-center">
                        @if ($year['is_active'])
                            <span class="absolute inline-flex h-3 w-3 shrink-0 animate-ping rounded-full bg-rapor-accent/60"></span>
                            <span class="relative inline-flex h-3 w-3 shrink-0 rounded-full bg-rapor-accent ring-2 ring-rapor-border dark:ring-rapor-border"></span>
                        @else
                            <span class="h-3 w-3 shrink-0 rounded-full bg-rapor-border ring-2 ring-rapor-surface dark:bg-rapor-border dark:ring-rapor-surface"></span>
                        @endif
                    </div>

                    @if (! $loop->last)
                        <div class="mt-1 w-px flex-1 bg-rapor-border dark:bg-rapor-border"></div>
                    @endif
                </div>

                <div class="min-w-0 flex-1 pb-4">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-rapor-text dark:text-rapor-text">{{ $year['name'] }}</span>
                        @if ($year['is_active'])
                            <x-filament::badge icon="heroicon-m-check-circle" color="primary">Aktif</x-filament::badge>
                        @endif
                        @if ($year['start_date'])
                            <span class="text-xs text-rapor-text-muted dark:text-rapor-text-muted">
                                {{ $year['start_date'] }} – {{ $year['end_date'] ?? '...' }}
                            </span>
                        @endif
                    </div>

                    <div class="space-y-2">
                        @forelse ($year['semesters'] as $sem)
                            @php
                                $percentage = $sem['grade_percentage'];
                                $barClass = $percentage >= 100
                                    ? 'bg-rapor-accent'
                                    : ($percentage > 0 ? 'bg-rapor-text-muted' : 'bg-rapor-border');
                            @endphp

                            <div class="flex items-center gap-3 rounded-lg px-3 py-1.5"
                                @class([
                                    'bg-rapor-surface-muted ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-accent' => $sem['is_active'],
                                    'bg-rapor-surface-muted ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border' => ! $sem['is_active'],
                                ])>
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $sem['is_active'] ? 'bg-rapor-accent' : 'bg-rapor-border dark:bg-rapor-border' }}"></span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-medium text-rapor-text dark:text-rapor-text">{{ $sem['name'] }}</span>
                                        @if ($sem['is_active'])
                                            <x-filament::badge color="primary" size="sm">Sekarang</x-filament::badge>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-3">
                                    <div class="h-2 w-20 shrink-0 overflow-hidden rounded-full bg-rapor-border dark:bg-rapor-border">
                                        <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <x-filament::badge
                                        :color="$sem['status_color'] ?? 'gray'"
                                        class="inline-flex w-14 shrink-0 items-center justify-center whitespace-nowrap rounded-full py-1 text-xs font-semibold leading-none"
                                    >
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

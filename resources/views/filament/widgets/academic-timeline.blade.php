<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full">
        <div class="mb-5 flex items-center gap-3 border-b border-rapor-border pb-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-rapor-accent/10 text-rapor-accent">
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <h2 class="font-display text-lg font-semibold tracking-tight text-rapor-ink-primary">Timeline Akademik</h2>
                @if ($activeSemester)
                    <p class="mt-0.5 text-xs text-rapor-ink-secondary">
                        Semester aktif:
                        <span class="font-mono font-medium tabular-nums text-rapor-ink-primary">{{ $activeSemester }}</span>
                    </p>
                @endif
            </div>
        </div>

        @forelse ($timeline as $year)
            <div class="relative flex gap-4 pb-5 last:pb-0">
                <div class="flex w-3 shrink-0 justify-center">
                    <span @class([
                        'mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ring-2',
                        'bg-rapor-accent ring-rapor-accent/25' => $year['is_active'],
                        'bg-rapor-border ring-transparent' => ! $year['is_active'],
                    ])></span>
                </div>

                <div class="min-w-0 flex-1 border-l border-rapor-border pl-4">
                    <div class="mb-2 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <span class="font-display text-base font-semibold text-rapor-ink-primary">{{ $year['name'] }}</span>
                        @if ($year['is_active'])
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-rapor-accent">Aktif</span>
                        @endif
                        @if ($year['start_date'])
                            <span class="font-mono text-xs tabular-nums text-rapor-ink-secondary">
                                {{ $year['start_date'] }} — {{ $year['end_date'] ?? '...' }}
                            </span>
                        @endif
                    </div>

                    @if ($year['semesters']->isEmpty())
                        <p class="py-2 text-xs text-rapor-ink-secondary">Belum ada semester pada tahun ajaran ini.</p>
                    @else
                        <div class="divide-y divide-rapor-border">
                            @foreach ($year['semesters'] as $sem)
                                <div @class([
                                    'flex items-center gap-3 py-2.5',
                                    'bg-rapor-surface-muted/60' => $sem['is_active'],
                                ])>
                                    <span @class([
                                        'h-1.5 w-1.5 shrink-0 rounded-full',
                                        'bg-rapor-accent' => $sem['is_active'],
                                        'bg-rapor-border' => ! $sem['is_active'],
                                    ])></span>

                                    <div class="min-w-0 flex-1">
                                        <span class="text-xs font-medium text-rapor-ink-primary">{{ $sem['name'] }}</span>
                                        @if ($sem['is_active'])
                                            <span class="ml-2 text-[10px] font-semibold uppercase tracking-wider text-rapor-accent">Sekarang</span>
                                        @endif
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <div class="h-1.5 w-12 overflow-hidden rounded-full bg-rapor-border">
                                            <div class="h-full rounded-full bg-rapor-accent transition-[width] duration-700"
                                                style="width: {{ $sem['grade_percentage'] }}%"></div>
                                        </div>
                                        <span class="w-9 text-end font-mono text-xs tabular-nums text-rapor-ink-secondary">
                                            {{ $sem['grade_percentage'] }}%
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-sm text-rapor-ink-secondary">
                Belum ada tahun ajaran. Tambahkan tahun ajaran untuk melihat timeline akademik.
            </p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>

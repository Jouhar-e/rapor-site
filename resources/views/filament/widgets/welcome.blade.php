<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 items-start gap-4">
                <div
                    class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-rapor-accent/10 ring-1 ring-rapor-accent/25">
                    @if ($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Lambang {{ $school?->name }}"
                            class="h-14 w-14 rounded-full object-contain mix-blend-multiply dark:invert dark:mix-blend-screen" />
                    @else
                        <x-filament::icon icon="heroicon-o-building-library"
                            class="h-8 w-8 text-rapor-accent" />
                    @endif
                </div>

                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-rapor-accent">
                        Register Akademik
                    </p>
                    <h1 class="mt-1 font-display text-2xl font-semibold leading-tight tracking-tight text-rapor-ink-primary sm:text-3xl">
                        {{ $school?->name ?? config('app.name', 'Sistem Informasi Rapor') }}
                    </h1>
                    <p class="mt-1 text-sm text-rapor-ink-secondary">
                        Sistem Informasi Rapor
                        @if ($school?->npsn)
                            <span class="font-mono text-xs tabular-nums">· NPSN {{ $school->npsn }}</span>
                        @endif
                    </p>
                    <p class="mt-2 text-xs text-rapor-ink-secondary">
                        {{ $greeting }}, {{ $user?->name }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 lg:justify-end">
                @if ($canViewGrades)
                    <a href="{{ route('filament.admin.resources.grades.index') }}"
                        class="inline-flex items-center gap-2 rounded-md bg-rapor-accent px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-rapor-accent/90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rapor-accent focus-visible:ring-offset-2 dark:text-[#071629]">
                        Nilai
                        <x-filament::icon icon="heroicon-o-arrow-up-right" class="h-3.5 w-3.5" />
                    </a>
                @endif

                @if ($canPrintReport)
                    <a href="{{ route('filament.admin.pages.cetak-rapot') }}"
                        class="inline-flex items-center gap-2 rounded-md px-3.5 py-2 text-xs font-semibold text-rapor-accent ring-1 ring-rapor-accent/30 transition hover:bg-rapor-accent/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rapor-accent">
                        Cetak Rapor
                        <x-filament::icon icon="heroicon-o-printer" class="h-3.5 w-3.5" />
                    </a>
                @endif
            </div>
        </div>

        <dl class="mt-6 grid gap-x-6 gap-y-3 border-t border-rapor-border pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="min-w-0">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Tahun Ajaran</dt>
                <dd class="mt-1 font-mono text-sm font-medium tabular-nums text-rapor-ink-primary">
                    TA: {{ $academicYear ?? '—' }}
                </dd>
            </div>

            <div class="min-w-0">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Semester</dt>
                <dd class="mt-1 font-mono text-sm font-medium tabular-nums text-rapor-ink-primary">
                    {{ $semester ?? '—' }}
                </dd>
            </div>

            <div class="min-w-0">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Tanggal</dt>
                <dd class="mt-1 font-mono text-sm font-medium tabular-nums text-rapor-ink-primary">{{ $date }}</dd>
            </div>

            <div class="min-w-0">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">Waktu</dt>
                <dd class="mt-1 font-mono text-sm font-medium tabular-nums text-rapor-ink-primary">{{ $time }} {{ $timezone }}</dd>
            </div>
        </dl>

        @if (! empty($homeroomClasses))
            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-rapor-border pt-4 text-xs text-rapor-ink-secondary">
                <span class="font-semibold uppercase tracking-wider">Kelas yang diampu</span>
                @foreach ($homeroomClasses as $className)
                    <span class="rounded-md bg-rapor-surface-muted px-2 py-1 font-medium text-rapor-ink-primary ring-1 ring-rapor-border">
                        {{ $className }}
                    </span>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

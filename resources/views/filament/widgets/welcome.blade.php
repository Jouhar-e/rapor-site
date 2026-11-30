<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-6">
            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo {{ $school?->name }}"
                    class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-rapor-border" />
            @else
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-rapor-surface-muted text-rapor-text-muted ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:text-rapor-text-muted dark:ring-rapor-border">
                    <x-filament::icon icon="heroicon-o-building-library" class="h-8 w-8" />
                </div>
            @endif

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-hand-raised"
                        class="h-6 w-6 shrink-0 text-rapor-accent dark:text-rapor-accent" />
                    <h2 class="text-xl font-semibold leading-tight text-rapor-text dark:text-rapor-text sm:text-2xl">
                        {{ $greeting }}, {{ $user?->name }}
                    </h2>
                </div>
                <p class="mt-1 text-sm text-rapor-text-muted dark:text-rapor-text-muted">
                    Selamat datang di Dashboard Sistem Informasi Rapot.
                </p>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2 rounded-xl bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border dark:bg-rapor-surface-muted dark:ring-rapor-border sm:gap-3">
            @if ($academicYear)
                <x-filament::badge icon="heroicon-o-academic-cap" color="primary">
                    TA: {{ $academicYear }}
                </x-filament::badge>
            @endif

            @if ($semester)
                <x-filament::badge icon="heroicon-o-book-open" color="primary">
                    Semester: {{ $semester }}
                </x-filament::badge>
            @endif

            <x-filament::badge icon="heroicon-o-calendar" color="gray">
                {{ $date }}
            </x-filament::badge>

            <x-filament::badge icon="heroicon-o-clock" color="primary">
                <span x-data="{ time: @js($time) }"
                    x-init="const tz = @js($timezoneIdentifier); const read = () => { const parts = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', hour12: false }).formatToParts(new Date()); return parts.find((p) => p.type === 'hour').value + '.' + parts.find((p) => p.type === 'minute').value; }; time = read(); setInterval(() => { time = read(); }, 30_000)">
                    <span x-text="time"></span> {{ $timezone }}
                </span>
            </x-filament::badge>
        </div>

        @if (! empty($homeroomClasses))
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-rapor-text-muted dark:text-rapor-text-muted">
                    Kelas yang diampu:
                </span>
                @foreach ($homeroomClasses as $className)
                    <x-filament::badge icon="heroicon-o-building-library" color="gray">
                        {{ $className }}
                    </x-filament::badge>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full">
        <div
            x-data="{
                timestamp: @js($timestamp),
                timezone: @js($timezoneIdentifier),
                greeting: @js($greeting),
                date: @js($date),
                time: @js($time),
                timer: null,
                startedAt: null,
                init() {
                    this.startedAt = Date.now();
                    const timeFormatter = new Intl.DateTimeFormat('en-GB', {
                        timeZone: this.timezone,
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hourCycle: 'h23',
                    });
                    const dateFormatter = new Intl.DateTimeFormat('id-ID', {
                        timeZone: this.timezone,
                        weekday: 'long',
                        day: '2-digit',
                        month: 'long',
                        year: 'numeric',
                    });
                    const hourFormatter = new Intl.DateTimeFormat('en-GB', {
                        timeZone: this.timezone,
                        hour: '2-digit',
                        hourCycle: 'h23',
                    });
                    const update = () => {
                        const currentTime = new Date(this.timestamp + Date.now() - this.startedAt);
                        const hour = Number(hourFormatter.format(currentTime));

                        this.time = timeFormatter.format(currentTime).replace(/:/g, '.');
                        this.date = dateFormatter.format(currentTime);
                        this.greeting = hour >= 4 && hour <= 10
                            ? 'Selamat Pagi'
                            : hour >= 11 && hour <= 14
                                ? 'Selamat Siang'
                                : hour >= 15 && hour <= 17
                                    ? 'Selamat Sore'
                                    : 'Selamat Malam';
                    };

                    update();
                    this.timer = setInterval(update, 1000);
                },
                destroy() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },
            }"
        >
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
                            <span x-text="greeting"></span>, {{ $user?->name }}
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
                    <span x-text="date"></span>
                </x-filament::badge>

                <x-filament::badge icon="heroicon-o-clock" color="primary">
                    <span><span x-text="time"></span> {{ $timezone }}</span>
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
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

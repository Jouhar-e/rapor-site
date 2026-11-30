<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Data Akademik"
        description="Pilih kelas, tahun ajaran, dan semester untuk memuat data nilai." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Siswa', 'value' => $totalStudents, 'icon' => 'heroicon-o-users'],
            ['label' => 'Total Nilai', 'value' => $totalGrades, 'icon' => 'heroicon-o-document-text'],
            ['label' => 'Diterbitkan', 'value' => $publishedGrades, 'icon' => 'heroicon-o-check-circle'],
            ['label' => 'Terkunci', 'value' => $lockedGrades, 'icon' => 'heroicon-o-lock-closed'],
        ] as $stat)
            <div class="flex items-center gap-4 rounded-lg border border-rapor-border bg-rapor-surface p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-rapor-surface-muted text-rapor-accent">
                    <x-filament::icon :icon="$stat['icon']" class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-rapor-ink-secondary">{{ $stat['label'] }}</p>
                    <p class="mt-0.5 font-mono text-2xl font-semibold tabular-nums text-rapor-ink-primary">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>

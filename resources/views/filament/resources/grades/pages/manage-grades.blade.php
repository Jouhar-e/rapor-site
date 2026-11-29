<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Data Akademik"
        description="Pilih kelas, tahun ajaran, dan semester untuk memuat data nilai." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Siswa', 'value' => $totalStudents, 'icon' => 'heroicon-o-users', 'bg' => 'bg-primary-50 dark:bg-primary-950/50', 'text' => 'text-primary-600 dark:text-primary-400'],
            ['label' => 'Total Nilai', 'value' => $totalGrades, 'icon' => 'heroicon-o-document-text', 'bg' => 'bg-info-50 dark:bg-info-950/50', 'text' => 'text-info-600 dark:text-info-400'],
            ['label' => 'Diterbitkan', 'value' => $publishedGrades, 'icon' => 'heroicon-o-check-circle', 'bg' => 'bg-success-50 dark:bg-success-950/50', 'text' => 'text-success-600 dark:text-success-400'],
            ['label' => 'Terkunci', 'value' => $lockedGrades, 'icon' => 'heroicon-o-lock-closed', 'bg' => 'bg-danger-50 dark:bg-danger-950/50', 'text' => 'text-danger-600 dark:text-danger-400'],
        ] as $stat)
            <div class="flex items-center gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg {{ $stat['bg'] }} {{ $stat['text'] }}">
                    <x-filament::icon :icon="$stat['icon']" class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                    <p class="mt-0.5 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>

<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Pencarian"
        description="Saring data kelas berdasarkan kriteria di bawah ini." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    @if (blank($this->treeData))
        <x-filament::empty-state icon="heroicon-o-academic-cap" heading="Tidak ada data kelas"
            description="Periksa kembali filter tahun ajaran, program, atau kelas. Jika data belum tersedia, tambahkan rombel dan peserta didik melalui menu Kelas." />
    @else
        <div
            wire:key="explore-classes-tree-{{ $this->academic_year_id ?? 'all' }}-{{ $this->program_id ?? 'all' }}-{{ $this->class_id ?? 'all' }}"
            x-data="{
                openYears: @js($this->expandedYearIds),
                openClasses: [],
                allYearIds: @js($this->treeYearIds),
                allClassIds: @js($this->treeClassIds),
                isYearOpen(yearId) { return this.openYears.includes(yearId) },
                toggleYear(yearId) {
                    this.openYears = this.openYears.includes(yearId)
                        ? this.openYears.filter((id) => id !== yearId)
                        : [...this.openYears, yearId];
                },
                isClassOpen(classId) { return this.openClasses.includes(classId) },
                toggleClass(classId) {
                    this.openClasses = this.openClasses.includes(classId)
                        ? this.openClasses.filter((id) => id !== classId)
                        : [...this.openClasses, classId];
                },
                toggleAll(open) {
                    this.openYears = open ? [...this.allYearIds] : [];
                    this.openClasses = open ? [...this.allClassIds] : [];
                },
            }"
            class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-filament::button size="sm" color="gray" icon="heroicon-o-arrows-pointing-in"
                    x-on:click="toggleAll(false)">
                    Tutup Semua
                </x-filament::button>
                <x-filament::button size="sm" color="primary" icon="heroicon-o-arrows-pointing-out" outlined
                    x-on:click="toggleAll(true)">
                    Buka Semua
                </x-filament::button>
            </div>

            @foreach ($this->treeData as $yearGroup)
                @php($yearId = (int) $yearGroup['year']->getKey())
                <x-filament::section>
                    <x-slot name="heading">
                        <button type="button" class="flex w-full items-center gap-3 text-start"
                            x-on:click="toggleYear({{ $yearId }})"
                            x-bind:aria-expanded="isYearOpen({{ $yearId }}) ? 'true' : 'false'">
                            <x-filament::icon
                                :icon="$yearGroup['year']->is_active ? 'heroicon-o-check-circle' : 'heroicon-o-clock'"
                                @class([
                                    'h-6 w-6 shrink-0',
                                    'text-success-500' => $yearGroup['year']->is_active,
                                    'text-gray-400 dark:text-gray-500' => ! $yearGroup['year']->is_active,
                                ]) />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-base font-semibold text-gray-950 dark:text-white">
                                    {{ $yearGroup['year']->name }}
                                </span>
                                <span class="mt-0.5 block text-xs tabular-nums text-gray-500 dark:text-gray-400">
                                    {{ count($yearGroup['classes']) }} kelas berjalan ·
                                    {{ $yearGroup['totalLearners'] }} peserta didik
                                </span>
                            </span>
                            <x-filament::icon icon="heroicon-o-chevron-down"
                                class="h-5 w-5 shrink-0 text-gray-400 transition-transform dark:text-gray-500"
                                x-bind:class="{ 'rotate-180': isYearOpen({{ $yearId }}) }" />
                        </button>
                    </x-slot>

                    @if ($yearGroup['year']->is_active)
                        <x-slot name="afterHeader">
                            <x-filament::badge color="success" icon="heroicon-m-check-circle">Aktif</x-filament::badge>
                        </x-slot>
                    @endif

                    <div x-show="isYearOpen({{ $yearId }})" x-collapse class="space-y-4">
                        @foreach ($yearGroup['classes'] as $classGroup)
                            @php($classId = (int) $classGroup['class']->getKey())
                            <div
                                class="overflow-hidden rounded-xl bg-gray-50/80 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                                    <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-start"
                                        x-on:click="toggleClass({{ $classId }})"
                                        x-bind:aria-expanded="isClassOpen({{ $classId }}) ? 'true' : 'false'">
                                        <x-filament::icon icon="heroicon-o-building-library"
                                            class="h-5 w-5 shrink-0 text-primary-500 dark:text-primary-400" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">
                                                {{ $classGroup['class']->name }}
                                            </span>
                                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                                {{ $classGroup['class']->program?->name ?? 'Program Tidak Ditentukan' }}
                                            </span>
                                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                                Wali kelas:
                                                {{ count($classGroup['homeroomTeachers']) ? implode(', ', $classGroup['homeroomTeachers']) : 'Belum ditentukan' }}
                                            </span>
                                        </span>
                                        <x-filament::icon icon="heroicon-o-chevron-down"
                                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform dark:text-gray-500"
                                            x-bind:class="{ 'rotate-180': isClassOpen({{ $classId }}) }" />
                                    </button>
                                    <x-filament::badge color="gray" size="sm" class="tabular-nums">
                                        {{ count($classGroup['learners']) }} siswa
                                    </x-filament::badge>
                                    <x-filament::button tag="a" size="xs" color="primary" outlined
                                        :href="route('filament.admin.resources.classes.learners', ['record' => $classGroup['class']->getKey()])"
                                        x-on:click.stop>
                                        Kelola
                                    </x-filament::button>
                                </div>

                                <div x-show="isClassOpen({{ $classId }})" x-collapse class="space-y-2 px-4 pb-4">
                                    @forelse ($classGroup['learners'] as $learner)
                                        <div
                                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-3 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span
                                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xs font-bold uppercase text-primary-600 ring-1 ring-primary-200 dark:bg-primary-950/50 dark:text-primary-400 dark:ring-primary-800/50">
                                                    {{ substr($learner->name, 0, 2) }}
                                                </span>
                                                <span class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                                                    {{ $learner->name }}
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($learner->nis)
                                                    <x-filament::badge color="info" size="sm" icon="heroicon-m-identification" class="tabular-nums">
                                                        NIS: {{ $learner->nis }}
                                                    </x-filament::badge>
                                                @endif
                                                @if ($learner->nisn)
                                                    <x-filament::badge color="success" size="sm" icon="heroicon-m-identification" class="tabular-nums">
                                                        NISN: {{ $learner->nisn }}
                                                    </x-filament::badge>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <x-filament::empty-state compact color="gray"
                                            icon="heroicon-o-user-group"
                                            heading="Belum ada peserta didik yang terdaftar di kelas ini." />
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endforeach

            <x-filament::callout color="primary" icon="heroicon-o-academic-cap" heading="Ringkasan">
                <x-slot name="description">
                    Menampilkan                     <strong class="tabular-nums">{{ count($this->treeData) }}</strong> tahun ajaran,
                    <strong class="tabular-nums">{{ $this->totalClasses }}</strong> kelas, dan
                    <strong class="tabular-nums">{{ $this->totalLearners }}</strong> peserta didik.
                </x-slot>
            </x-filament::callout>
        </div>
    @endif
</x-filament-panels::page>

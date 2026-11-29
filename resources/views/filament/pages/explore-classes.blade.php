<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Pencarian"
        description="Saring data kelas berdasarkan kriteria di bawah ini." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    @if (blank($this->treeData))
        <x-filament::empty-state icon="heroicon-o-academic-cap" heading="Tidak ada data kelas"
            description="Belum ada kelas atau peserta didik yang cocok dengan kriteria filter Anda saat ini." />
    @else
        <div x-data="{ expandAll: @js($this->expandAll) }" class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-filament::button size="sm" color="gray" icon="heroicon-o-arrows-pointing-in"
                    x-on:click="expandAll = false; $wire.set('expandAll', false)">
                    Tutup Semua
                </x-filament::button>
                <x-filament::button size="sm" color="primary" icon="heroicon-o-arrows-pointing-out" outlined
                    x-on:click="expandAll = true; $wire.set('expandAll', true)">
                    Buka Semua
                </x-filament::button>
            </div>

            @foreach ($this->treeData as $yearGroup)
                <x-filament::section x-data="{ open: expandAll }" x-effect="open = expandAll">
                    <x-slot name="heading">
                        <button type="button" class="flex w-full items-center gap-3 text-start"
                            x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'">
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
                                <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                    {{ count($yearGroup['classes']) }} kelas berjalan ·
                                    {{ $yearGroup['totalLearners'] }} peserta didik
                                </span>
                            </span>
                            <x-filament::icon icon="heroicon-o-chevron-down"
                                class="h-5 w-5 shrink-0 text-gray-400 transition-transform dark:text-gray-500"
                                x-bind:class="{ 'rotate-180': open }" />
                        </button>
                    </x-slot>

                    @if ($yearGroup['year']->is_active)
                        <x-slot name="afterHeader">
                            <x-filament::badge color="success" icon="heroicon-m-check-circle">Aktif</x-filament::badge>
                        </x-slot>
                    @endif

                    <div x-show="open" x-collapse class="space-y-4">
                        @foreach ($yearGroup['classes'] as $classGroup)
                            <div x-data="{ openClass: expandAll }" x-effect="openClass = expandAll"
                                class="overflow-hidden rounded-xl bg-gray-50/80 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                                    <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-start"
                                        x-on:click="openClass = !openClass"
                                        x-bind:aria-expanded="openClass ? 'true' : 'false'">
                                        <x-filament::icon icon="heroicon-o-building-library"
                                            class="h-5 w-5 shrink-0 text-primary-500 dark:text-primary-400" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">
                                                {{ $classGroup['class']->name }}
                                            </span>
                                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                                {{ $classGroup['class']->program?->name ?? 'Program Tidak Ditentukan' }}
                                            </span>
                                        </span>
                                        <x-filament::icon icon="heroicon-o-chevron-down"
                                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform dark:text-gray-500"
                                            x-bind:class="{ 'rotate-180': openClass }" />
                                    </button>
                                    <x-filament::badge color="gray" size="sm">
                                        {{ count($classGroup['learners']) }} siswa
                                    </x-filament::badge>
                                    <x-filament::button tag="a" size="xs" color="primary" outlined
                                        :href="route('filament.admin.resources.classes.learners', ['record' => $classGroup['class']->getKey()])"
                                        x-on:click.stop>
                                        Kelola
                                    </x-filament::button>
                                </div>

                                <div x-show="openClass" x-collapse class="space-y-2 px-4 pb-4">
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
                                                    <x-filament::badge color="info" size="sm" icon="heroicon-m-identification">
                                                        NIS: {{ $learner->nis }}
                                                    </x-filament::badge>
                                                @endif
                                                @if ($learner->nisn)
                                                    <x-filament::badge color="success" size="sm" icon="heroicon-m-identification">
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
                    Menampilkan <strong>{{ count($this->treeData) }}</strong> tahun ajaran,
                    <strong>{{ $this->totalClasses }}</strong> kelas, dan
                    <strong>{{ $this->totalLearners }}</strong> peserta didik.
                </x-slot>
            </x-filament::callout>
        </div>
    @endif
</x-filament-panels::page>

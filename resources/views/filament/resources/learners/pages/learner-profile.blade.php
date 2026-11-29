<x-filament-panels::page>
    @php
        $cl = $currentClassLearner;
    @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-filament::section class="h-full" icon="heroicon-o-user" heading="Profil Peserta Didik">
            <div class="flex flex-col items-center gap-4 text-center">
                <div
                    class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-primary-50 text-xl font-bold text-primary-600 ring-1 ring-primary-200 dark:bg-primary-950/50 dark:text-primary-400 dark:ring-primary-800/50">
                    {{ substr($learner->name, 0, 2) }}
                </div>
                <div class="min-w-0">
                    <h3 class="truncate text-base font-semibold text-gray-950 dark:text-white">{{ $learner->name }}</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ $learner->nis }} / {{ $learner->nisn ?? '-' }}
                    </p>
                </div>

                <dl class="w-full divide-y divide-gray-200/70 text-start text-sm dark:divide-white/10">
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-gray-500 dark:text-gray-400">Program</dt>
                        <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $learner->program?->name ?? '-' }}</dd>
                    </div>
                    @if ($cl)
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <dt class="text-gray-500 dark:text-gray-400">Kelas</dt>
                            <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $cl->classes?->name ?? '-' }}</dd>
                        </div>
                    @endif
                    @if ($cl?->academicYear)
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <dt class="text-gray-500 dark:text-gray-400">Tahun Ajaran</dt>
                            <dd class="text-end font-medium text-gray-950 dark:text-white">{{ $cl->academicYear->name }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-gray-500 dark:text-gray-400">Jenis Kelamin</dt>
                        <dd class="text-end font-medium text-gray-950 dark:text-white">
                            {{ $learner->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                        <dd class="text-end">
                            <x-filament::badge :color="$learner->status === 'alumni' ? 'gray' : 'success'" size="sm">
                                {{ ucfirst($learner->status ?? 'aktif') }}
                            </x-filament::badge>
                        </dd>
                    </div>
                </dl>
            </div>
        </x-filament::section>

        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-filament::section compact icon="heroicon-o-funnel" heading="Filter Semester">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="semester_id">
                        <option value="">Semua Semester</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}">{{ $sem->academicYear->name }} - {{ $sem->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </x-filament::section>

            <x-filament::section icon="heroicon-o-document-text" heading="Nilai Akademik" collapsible>
                @if ($grades->isEmpty())
                    <x-filament::empty-state compact icon="heroicon-o-document-text" heading="Belum ada nilai." />
                @else
                    <div class="fi-ta-ctn overflow-x-auto">
                        <table class="fi-ta-table w-full min-w-[44rem] text-sm">
                            <thead class="bg-gray-50/80 dark:bg-white/5">
                                <tr>
                                    @foreach (['Mapel', 'Tugas', 'PTS', 'PAS', 'Praktik', 'Akhir', 'Predikat', 'Status'] as $header)
                                        <th
                                            class="whitespace-nowrap px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 {{ in_array($header, ['Tugas', 'PTS', 'PAS', 'Praktik', 'Akhir', 'Predikat', 'Status'], true) ? 'text-center' : 'text-start' }}">
                                            {{ $header }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200/70 dark:divide-white/10">
                                @foreach ($grades as $grade)
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="whitespace-nowrap px-3 py-2.5 font-medium text-gray-950 dark:text-white">
                                            {{ $grade->subject?->name ?? '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">{{ $grade->task_score ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">{{ $grade->pts_score ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">{{ $grade->pas_score ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">{{ $grade->practice_score ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center font-semibold text-gray-950 dark:text-white">{{ $grade->final_score ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center text-gray-700 dark:text-gray-300">{{ $grade->predicate ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-center">
                                            <x-filament::badge size="sm"
                                                :color="match ($grade->status) { 'published' => 'success', 'locked' => 'info', default => 'warning' }">
                                                {{ ucfirst($grade->status ?? 'draft') }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section icon="heroicon-o-clipboard-document-check" heading="Ringkasan Absensi" collapsible>
                @if ($attendanceSummary['total'] === 0)
                    <x-filament::empty-state compact icon="heroicon-o-clipboard-document-check"
                        heading="Belum ada data absensi." />
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <x-filament::callout color="success" icon="heroicon-o-heart"
                            :heading="(string) $attendanceSummary['sick']" description="Sakit" />
                        <x-filament::callout color="warning" icon="heroicon-o-information-circle"
                            :heading="(string) $attendanceSummary['permission']" description="Izin" />
                        <x-filament::callout color="danger" icon="heroicon-o-x-circle"
                            :heading="(string) $attendanceSummary['absent']" description="Alpha" />
                        <x-filament::callout color="gray" icon="heroicon-o-calculator"
                            :heading="(string) $attendanceSummary['total']" description="Total" />
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section icon="heroicon-o-star" heading="Ekstrakurikuler" collapsible>
                @if ($extracurriculars->isEmpty())
                    <x-filament::empty-state compact icon="heroicon-o-star"
                        heading="Belum ada kegiatan ekstrakurikuler." />
                @else
                    <div class="space-y-2">
                        @foreach ($extracurriculars as $extra)
                            <div
                                class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg bg-gray-50/80 px-4 py-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <span class="text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ $extra->extracurricular?->name ?? '-' }}
                                </span>
                                @if ($extra->score)
                                    <x-filament::badge color="primary" size="sm">Nilai: {{ $extra->score }}</x-filament::badge>
                                @endif
                                @if ($extra->description)
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $extra->description }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section icon="heroicon-o-document-text" heading="Catatan Wali Kelas" collapsible>
                @if ($homeroomNotes->isEmpty())
                    <x-filament::empty-state compact icon="heroicon-o-document-text"
                        heading="Belum ada catatan wali kelas." />
                @else
                    <div class="space-y-3">
                        @foreach ($homeroomNotes as $note)
                            <div class="rounded-lg bg-gray-50/80 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                                    <x-filament::badge color="gray" size="sm">{{ $note->semester?->name ?? '-' }}</x-filament::badge>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $note->created_at?->format('d M Y') }}
                                    </span>
                                </div>
                                <p class="text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                                    {{ $note->notes ?? $note->description ?? '-' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>

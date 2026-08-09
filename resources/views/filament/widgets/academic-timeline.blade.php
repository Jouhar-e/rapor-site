<x-filament-widgets::widget>
    <x-filament::section style="height: 100%;">

        {{-- ==============================
             BAGIAN HEADER
             ============================== --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                    class="bg-amber-100 text-amber-600 border-amber-200 dark:bg-amber-500/20 dark:border-amber-500/30 dark:text-amber-400">
                    <span
                        style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;">
                        <x-filament::icon icon="heroicon-o-clock" class="w-5 h-5" />
                    </span>
                </div>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 600; margin: 0;" class="text-gray-900 dark:text-white">
                        Timeline Akademik
                    </h3>
                    @if ($activeSemester)
                        <p style="font-size: 0.75rem; margin: 0; margin-top: 0.25rem;"
                            class="text-gray-500 dark:text-slate-400">
                            Semester aktif: <strong class="text-gray-900 dark:text-white">{{ $activeSemester }}</strong>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- ==============================
             BAGIAN LIST TIMELINE
             ============================== --}}
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            @forelse ($timeline as $year)
                <div style="display: flex; gap: 1rem;">

                    {{-- Garis & Titik Indikator Vertikal --}}
                    <div
                        style="display: flex; flex-direction: column; align-items: center; width: 20px; flex-shrink: 0;">
                        <div style="width: 14px; height: 14px; border-radius: 9999px; border-width: 2px; border-style: solid; flex-shrink: 0;"
                            class="{{ $year['is_active'] ? 'bg-blue-500 border-blue-200 dark:border-blue-900' : 'bg-gray-300 dark:bg-slate-600 border-white dark:border-slate-800' }}">
                        </div>

                        @if (!$loop->last)
                            <div style="width: 2px; flex: 1; min-height: 20px;"
                                class="bg-gray-200 dark:bg-slate-700/80">
                            </div>
                        @endif
                    </div>

                    {{-- Konten Tahun Ajaran --}}
                    <div style="flex: 1; min-width: 0; padding-bottom: 0.5rem;">

                        {{-- Header Tahun Ajaran --}}
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <span style="font-size: 0.875rem; font-weight: 600;" class="text-gray-900 dark:text-white">
                                {{ $year['name'] }}
                            </span>
                            @if ($year['is_active'])
                                <span
                                    style="font-size: 0.625rem; font-weight: 600; padding: 0.125rem 0.5rem; border-radius: 9999px;"
                                    class="bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400">
                                    Aktif
                                </span>
                            @endif
                            @if ($year['start_date'])
                                <span style="font-size: 0.75rem;" class="text-gray-500 dark:text-slate-400">
                                    {{ $year['start_date'] }} - {{ $year['end_date'] ?? '...' }}
                                </span>
                            @endif
                        </div>

                        {{-- List Semester di dalam Tahun Ajaran --}}
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            @forelse ($year['semesters'] as $sem)
                                <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border-width: 1px; border-style: solid;"
                                    class="{{ $sem['is_active'] ? 'bg-blue-50/50 border-blue-200 dark:bg-blue-900/20 dark:border-blue-800/40' : 'bg-gray-50 border-gray-200 dark:bg-slate-800/80 dark:border-slate-700/60' }}">

                                    {{-- Titik Semester --}}
                                    <div style="width: 8px; height: 8px; border-radius: 9999px; flex-shrink: 0;"
                                        class="{{ $sem['is_active'] ? 'bg-blue-500' : 'bg-gray-300 dark:bg-slate-600' }}">
                                    </div>

                                    <span style="font-size: 0.8125rem; font-weight: 500; flex: 1;"
                                        class="text-gray-700 dark:text-slate-300">
                                        {{ $sem['name'] }}
                                        @if ($sem['is_active'])
                                            <span style="font-size: 0.625rem; font-weight: 600; margin-left: 0.25rem;"
                                                class="text-blue-600 dark:text-blue-400">
                                                &bull; Sekarang
                                            </span>
                                        @endif
                                    </span>

                                    {{-- Progress Bar Kelengkapan Nilai --}}
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div style="width: 48px; height: 6px; border-radius: 9999px; overflow: hidden;"
                                            class="bg-gray-200 dark:bg-slate-700/80">
                                            <div style="height: 100%; border-radius: 9999px; width: {{ $sem['grade_percentage'] }}%;"
                                                class="{{ $sem['grade_percentage'] >= 100 ? 'bg-emerald-500' : ($sem['grade_percentage'] > 0 ? 'bg-amber-500' : 'bg-red-500') }}">
                                            </div>
                                        </div>
                                        <span
                                            style="font-size: 0.75rem; font-weight: 600; min-width: 2rem; text-align: right;"
                                            class="{{ $sem['grade_percentage'] >= 100 ? 'text-emerald-600 dark:text-emerald-400' : ($sem['grade_percentage'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400') }}">
                                            {{ $sem['grade_percentage'] }}%
                                        </span>
                                    </div>

                                </div>
                            @empty
                                <p style="font-size: 0.75rem; margin: 0;" class="text-gray-500 dark:text-slate-500">
                                    Belum ada semester
                                </p>
                            @endforelse
                        </div>

                    </div>

                </div>
            @empty
                <div style="padding: 2rem 0; text-align: center; font-size: 0.875rem;"
                    class="text-gray-400 dark:text-slate-500">
                    Belum ada tahun ajaran.
                </div>
            @endforelse
        </div>

    </x-filament::section>
</x-filament-widgets::widget>

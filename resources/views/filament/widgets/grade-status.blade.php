<x-filament-widgets::widget>
    <x-filament::section style="height: 100%;">

        {{-- ==============================
             BAGIAN HEADER
             ============================== --}}
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                    class="bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-500/20 dark:border-emerald-500/30 dark:text-emerald-400">
                    <span
                        style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;">
                        <x-filament::icon icon="heroicon-o-check-badge" class="w-5 h-5" />
                    </span>
                </div>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 600; margin: 0;" class="text-gray-900 dark:text-white">
                        Status Nilai Per Kelas
                    </h3>
                    @if ($semesterName)
                        <p style="font-size: 0.75rem; margin: 0;" class="text-gray-500 dark:text-slate-400">
                            Semester: <strong class="text-gray-900 dark:text-white">{{ $semesterName }}</strong>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- ==============================
             BAGIAN KONTEN / LIST KELAS
             ============================== --}}
        @if ($classes->isEmpty())
            <div style="text-align: center; padding: 2rem 0; font-size: 0.875rem;"
                class="text-gray-400 dark:text-slate-500">
                Tidak ada kelas aktif di semester ini.
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">

                @foreach ($classes as $class)
                    <div style="padding: 0.75rem 1rem; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                        class="bg-gray-50 dark:bg-slate-800/80 border-gray-200 dark:border-slate-700/60">

                        <div
                            style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                                <div style="width: 10px; height: 10px; border-radius: 9999px; flex-shrink: 0;"
                                    class="{{ $class['status'] === 'complete' ? 'bg-emerald-500' : ($class['status'] === 'partial' ? 'bg-amber-500' : 'bg-rose-500') }}">
                                </div>
                                <span style="font-size: 0.8125rem; font-weight: 600;"
                                    class="text-gray-900 dark:text-white">
                                    {{ $class['name'] }}
                                </span>
                                @if ($class['program'])
                                    <span style="font-size: 0.6875rem;" class="text-gray-400 dark:text-slate-400">
                                        {{ $class['program'] }}{{ $class['phase'] ? ' - ' . $class['phase'] : '' }}
                                    </span>
                                @endif
                            </div>
                            <span style="font-size: 0.75rem; font-weight: 600;"
                                class="text-gray-600 dark:text-slate-300">
                                {{ $class['percentage'] }}%
                            </span>
                        </div>

                        <div style="height: 6px; width: 100%; border-radius: 9999px; overflow: hidden; margin-bottom: 0.5rem;"
                            class="bg-gray-200 dark:bg-slate-700/80">
                            <div style="height: 100%; border-radius: 9999px; width: {{ $class['percentage'] }}%;"
                                class="{{ $class['status'] === 'complete' ? 'bg-emerald-500' : ($class['status'] === 'partial' ? 'bg-amber-500' : 'bg-rose-500') }}">
                            </div>
                        </div>

                        <div style="display: flex; gap: 1rem; font-size: 0.75rem;">
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">
                                &#10003; {{ $class['completed'] }} Selesai
                            </span>
                            <span class="text-amber-600 dark:text-amber-400 font-medium">
                                &#9679; {{ $class['draft'] }} Draft
                            </span>
                            <span class="text-gray-400 dark:text-slate-400">
                                &#8212; {{ $class['not_started'] }} Belum
                            </span>
                            <span class="text-gray-600 dark:text-slate-300 font-medium" style="margin-left: auto;">
                                {{ $class['total_learners'] }} WB
                            </span>
                        </div>

                    </div>
                @endforeach

            </div>
        @endif

    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
    <x-filament::section class="h-full">

        {{-- ==============================
             BAGIAN ATAS: LOGO & SAPAAN
             ============================== --}}
        <div style="display: flex; align-items: center; gap: 1rem;">

            {{-- Logo Sekolah --}}
            @php
                $logoPath = !empty($school?->logo) ? storage_path('app/private/' . $school->logo) : null;
                $logoBase64 = null;

                if ($logoPath && file_exists($logoPath)) {
                    $mime = mime_content_type($logoPath);
                    $data = base64_encode(file_get_contents($logoPath));
                    $logoBase64 = "data:{$mime};base64,{$data}";
                }
            @endphp

            @if ($logoBase64)
                <img src="{{ $logoBase64 }}" alt="Logo {{ $school->name }}"
                    style="width: 60px; height: 60px; min-width: 60px; min-height: 60px; max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 0.5rem;"
                    class="ring-1 ring-gray-200 dark:ring-slate-700/60" />
            @else
                <div style="width: 60px; height: 60px; min-width: 60px; min-height: 60px; border-radius: 0.5rem; display: flex; align-items: center; justify-content: center;"
                    class="bg-gray-100 dark:bg-slate-800/80 ring-1 ring-gray-200 dark:ring-slate-700/60">
                    <span
                        style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"
                        class="text-gray-400 dark:text-slate-400">
                        <x-filament::icon icon="heroicon-o-building-library" class="w-8 h-8" />
                    </span>
                </div>
            @endif

            {{-- Teks Sapaan --}}
            <div style="flex: 1; min-width: 0;">
                <h2 style="font-size: 1.5rem; font-weight: 600; line-height: 1.2; margin: 0;"
                    class="text-gray-900 dark:text-white">
                    👋 {{ $greeting }}, {{ $user->name }}
                </h2>
                <p style="font-size: 0.875rem; margin: 0.25rem 0 0 0;" class="text-gray-500 dark:text-slate-400">
                    Selamat datang di Dashboard Sistem Informasi Rapot.
                </p>
            </div>

        </div>

        {{-- ==============================
             BAGIAN BAWAH: INFORMASI AKADEMIK
             ============================== --}}
        <div style="margin-top: 1.25rem; display: flex; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; font-size: 0.875rem; font-weight: 500;"
            class="bg-gray-50 dark:bg-slate-800/80 border border-gray-200 dark:border-slate-700/60 shadow-sm">

            {{-- Tahun Ajaran --}}
            @if ($academicYear)
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span
                        style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;"
                        class="text-blue-500 dark:text-blue-400">
                        <x-filament::icon icon="heroicon-o-academic-cap" class="w-5 h-5" />
                    </span>
                    <span class="text-gray-600 dark:text-slate-300">TA: <strong
                            class="text-gray-900 dark:text-white">{{ $academicYear }}</strong></span>
                </div>
                <span class="text-gray-300 dark:text-slate-600">|</span>
            @endif

            {{-- Semester --}}
            @if ($semester)
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span
                        style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;"
                        class="text-blue-500 dark:text-blue-400">
                        <x-filament::icon icon="heroicon-o-book-open" class="w-5 h-5" />
                    </span>
                    <span class="text-gray-600 dark:text-slate-300">Semester: <strong
                            class="text-gray-900 dark:text-white">{{ $semester }}</strong></span>
                </div>
                <span class="text-gray-300 dark:text-slate-600">|</span>
            @endif

            {{-- Tanggal --}}
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span
                    style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;"
                    class="text-blue-500 dark:text-blue-400">
                    <x-filament::icon icon="heroicon-o-calendar" class="w-5 h-5" />
                </span>
                <span class="text-gray-600 dark:text-slate-300">{{ $date }}</span>
            </div>

            <span class="text-gray-300 dark:text-slate-600">|</span>

            {{-- Jam (Live dengan Alpine.js) --}}
            <div style="display: flex; align-items: center; gap: 0.5rem;" x-data="{ time: '{{ $time }}' }"
                x-init="setInterval(() => {
                    const now = new Date();
                    const h = String(now.getHours()).padStart(2, '0');
                    const m = String(now.getMinutes()).padStart(2, '0');
                    time = h + '.' + m;
                }, 1000)">
                <span
                    style="width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;"
                    class="text-blue-500 dark:text-blue-400">
                    <x-filament::icon icon="heroicon-o-clock" class="w-5 h-5" />
                </span>
                <span class="text-gray-600 dark:text-slate-300"><strong class="text-gray-900 dark:text-white"
                        x-text="time"></strong> {{ $timezone }}</span>
            </div>

        </div>

    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
    <x-filament::section style="height: 100%;">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">

            @foreach ($cards as $card)
                @php
                    // Palet warna agar background ikon tidak flat dan menyesuaikan mode gelap
                    $themeColors = [
                        'primary' => [
                            'bg' => 'bg-blue-50 dark:bg-blue-900/30',
                            'text' => 'text-blue-600 dark:text-blue-400',
                        ],
                        'success' => [
                            'bg' => 'bg-emerald-50 dark:bg-emerald-900/30',
                            'text' => 'text-emerald-600 dark:text-emerald-400',
                        ],
                        'warning' => [
                            'bg' => 'bg-amber-50 dark:bg-amber-900/30',
                            'text' => 'text-amber-600 dark:text-amber-400',
                        ],
                        'info' => ['bg' => 'bg-sky-50 dark:bg-sky-900/30', 'text' => 'text-sky-600 dark:text-sky-400'],
                        'danger' => [
                            'bg' => 'bg-rose-50 dark:bg-rose-900/30',
                            'text' => 'text-rose-600 dark:text-rose-400',
                        ],
                        'gray' => [
                            'bg' => 'bg-gray-100 dark:bg-slate-700/50',
                            'text' => 'text-gray-700 dark:text-slate-300',
                        ],
                    ];

                    $colorKey = $card['color'] ?? 'primary';
                    $bgClass = $themeColors[$colorKey]['bg'] ?? $themeColors['primary']['bg'];
                    $textClass = $themeColors[$colorKey]['text'] ?? $themeColors['primary']['text'];
                @endphp

                {{-- Card Box --}}
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 1.5rem; border-radius: 0.75rem; border-width: 1px; border-style: solid;"
                    class="bg-white dark:bg-slate-800/80 border-gray-200 dark:border-slate-700/60 shadow-sm">

                    {{-- Bagian Kiri: Informasi Teks --}}
                    <div style="display: flex; flex-direction: column; gap: 0.3rem;">

                        {{-- Label --}}
                        <span style="font-size: 0.875rem; font-weight: 500;" class="text-gray-500 dark:text-slate-400">
                            {{ $card['label'] }}
                        </span>

                        {{-- Value Angka Besar --}}
                        <span style="font-size: 1.875rem; font-weight: 700; line-height: 1.2;"
                            class="text-gray-900 dark:text-white">
                            {{ $card['value'] }}
                        </span>

                        {{-- Trend --}}
                        @if (!empty($card['trend']))
                            <span style="font-size: 0.875rem; font-weight: 500;"
                                class="text-emerald-600 dark:text-emerald-400">
                                {{ $card['trend'] }}
                            </span>
                        @endif

                    </div>

                    {{-- Bagian Kanan: Ikon dalam Kotak --}}
                    <div style="display: flex; align-items: center; justify-content: center; width: 56px; height: 56px; flex-shrink: 0; border-radius: 1rem;"
                        class="{{ $bgClass }} {{ $textClass }}">
                        <span
                            style="width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;">
                            <x-filament::icon :icon="$card['icon']" class="w-7 h-7" />
                        </span>
                    </div>

                </div>
            @endforeach

        </div>
    </x-filament::section>
</x-filament-widgets::widget>

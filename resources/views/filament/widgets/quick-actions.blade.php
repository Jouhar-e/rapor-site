<x-filament-widgets::widget>
    {{-- Tambahan style="height: 100%;" agar tinggi merata --}}
    <x-filament::section style="height: 100%;">

        <div style="margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin: 0;" class="text-gray-900 dark:text-white">
                Pintasan Cepat
            </h3>
            <p style="font-size: 0.875rem; margin: 0.25rem 0 0 0;" class="text-gray-500 dark:text-slate-400">
                Akses cepat ke menu utama sistem
            </p>
        </div>

        @php
            $actions = auth()->user()?->hasRole('admin') ? $adminActions : $tutorActions;

            // Palet warna yang sudah dioptimalkan untuk Elegant Dark Mode
            $themeColors = [
                'primary' => [
                    'bg' => 'bg-blue-50 dark:bg-blue-900/30',
                    'text' => 'text-blue-600 dark:text-blue-400',
                    'border' => 'border-blue-200 dark:border-blue-800/50',
                ],
                'success' => [
                    'bg' => 'bg-emerald-50 dark:bg-emerald-900/30',
                    'text' => 'text-emerald-600 dark:text-emerald-400',
                    'border' => 'border-emerald-200 dark:border-emerald-800/50',
                ],
                'warning' => [
                    'bg' => 'bg-amber-50 dark:bg-amber-900/30',
                    'text' => 'text-amber-600 dark:text-amber-400',
                    'border' => 'border-amber-200 dark:border-amber-800/50',
                ],
                'info' => [
                    'bg' => 'bg-sky-50 dark:bg-sky-900/30',
                    'text' => 'text-sky-600 dark:text-sky-400',
                    'border' => 'border-sky-200 dark:border-sky-800/50',
                ],
                'danger' => [
                    'bg' => 'bg-rose-50 dark:bg-rose-900/30',
                    'text' => 'text-rose-600 dark:text-rose-400',
                    'border' => 'border-rose-200 dark:border-rose-800/50',
                ],
                'gray' => [
                    'bg' => 'bg-gray-100 dark:bg-slate-700/50',
                    'text' => 'text-gray-600 dark:text-slate-300',
                    'border' => 'border-gray-200 dark:border-slate-600/50',
                ],
            ];
        @endphp

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">

            @foreach ($actions as $action)
                @php
                    $color = $themeColors[$action['color']] ?? $themeColors['primary'];
                @endphp

                <a href="{{ $action['url'] }}"
                    style="display: flex; align-items: center; gap: 1rem; padding: 1rem; border-radius: 0.75rem; text-decoration: none;"
                    class="bg-white dark:bg-slate-800/80 border border-gray-200 dark:border-slate-700/60 hover:border-blue-400 dark:hover:border-blue-500 transition shadow-sm">

                    <div style="display: flex; align-items: center; justify-content: center; width: 48px; height: 48px; flex-shrink: 0; border-radius: 0.5rem; border-width: 1px; border-style: solid;"
                        class="{{ $color['bg'] }} {{ $color['text'] }} {{ $color['border'] }}">
                        <span
                            style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                            <x-filament::icon :icon="$action['icon']" class="w-6 h-6" />
                        </span>
                    </div>

                    <div style="flex: 1; min-width: 0;">
                        <h4 style="font-size: 0.875rem; font-weight: 600; margin: 0;"
                            class="text-gray-900 dark:text-white">
                            {{ $action['label'] }}
                        </h4>
                        <p style="font-size: 0.75rem; margin: 0.25rem 0 0 0;" class="text-gray-500 dark:text-slate-400">
                            {{ $action['description'] }}
                        </p>
                    </div>

                </a>
            @endforeach

        </div>

    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            @php
                $themeColors = [
                    'primary' => [
                        'bg' => 'bg-primary-50 dark:bg-primary-950/50',
                        'text' => 'text-primary-600 dark:text-primary-400',
                    ],
                    'success' => [
                        'bg' => 'bg-success-50 dark:bg-success-950/50',
                        'text' => 'text-success-600 dark:text-success-400',
                    ],
                    'warning' => [
                        'bg' => 'bg-warning-50 dark:bg-warning-950/50',
                        'text' => 'text-warning-600 dark:text-warning-400',
                    ],
                    'info' => [
                        'bg' => 'bg-info-50 dark:bg-info-950/50',
                        'text' => 'text-info-600 dark:text-info-400',
                    ],
                ];

                $colorKey = $card['color'] ?? 'primary';
                $bgClass = $themeColors[$colorKey]['bg'] ?? $themeColors['primary']['bg'];
                $textClass = $themeColors[$colorKey]['text'] ?? $themeColors['primary']['text'];
            @endphp

            <div class="flex flex-col gap-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                            {{ $card['value'] }}
                        </p>
                    </div>

                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg {{ $bgClass }} {{ $textClass }}">
                        <x-filament::icon :icon="$card['icon']" class="h-6 w-6" />
                    </span>
                </div>

                @if (! empty($card['trend']))
                    <x-filament::badge :color="$card['trend_color'] ?? 'gray'" :icon="$card['trend_icon'] ?? null" size="sm" class="w-fit">
                        {{ $card['trend'] }}
                    </x-filament::badge>
                @endif
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>

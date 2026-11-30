<x-filament-widgets::widget>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            @php
                $themeColors = [
                    'primary' => [
                        'bg' => 'bg-rapor-surface-muted dark:bg-rapor-surface-muted',
                        'text' => 'text-rapor-accent dark:text-rapor-accent',
                    ],
                    'success' => [
                        'bg' => 'bg-rapor-surface-muted dark:bg-rapor-surface-muted',
                        'text' => 'text-rapor-accent dark:text-rapor-accent',
                    ],
                    'warning' => [
                        'bg' => 'bg-rapor-surface-muted dark:bg-rapor-surface-muted',
                        'text' => 'text-rapor-accent dark:text-rapor-accent',
                    ],
                    'info' => [
                        'bg' => 'bg-rapor-surface-muted dark:bg-rapor-surface-muted',
                        'text' => 'text-rapor-accent dark:text-rapor-accent',
                    ],
                ];

                $colorKey = $card['color'] ?? 'primary';
                $bgClass = $themeColors[$colorKey]['bg'] ?? $themeColors['primary']['bg'];
                $textClass = $themeColors[$colorKey]['text'] ?? $themeColors['primary']['text'];
            @endphp

            <div class="flex flex-col gap-4 rounded-xl bg-rapor-surface p-6 shadow-sm ring-1 ring-rapor-border dark:bg-rapor-surface dark:ring-rapor-border">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-rapor-text-muted dark:text-rapor-text-muted">{{ $card['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold tracking-tight text-rapor-text dark:text-rapor-text">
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

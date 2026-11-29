<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full" heading="Aktivitas Terbaru" icon="heroicon-o-bolt" icon-color="primary">
        <div class="flex flex-col gap-4">
            @forelse ($activities as $activity)
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-50 text-gray-500 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10">
                        <x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                            {{ $actionLabels[$activity->action] ?? ucfirst($activity->action ?? 'Aktivitas') }}
                            @if ($activity->model_basename)
                                <span class="text-gray-500 dark:text-gray-400">pada {{ $activity->model_basename }}</span>
                            @endif
                        </p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <x-filament::badge color="gray" size="xs">{{ $activity->action ?? 'aktivitas' }}</x-filament::badge>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $activity->created_at?->diffForHumans() ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <x-filament::empty-state compact icon="heroicon-o-bolt" heading="Belum ada aktivitas yang tercatat." />
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

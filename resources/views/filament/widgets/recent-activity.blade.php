<x-filament-widgets::widget class="h-full">
    <x-filament::section class="h-full" heading="Aktivitas Terbaru" icon="heroicon-o-bolt" icon-color="primary">
        <div class="divide-y divide-rapor-border">
            @forelse ($activities as $activity)
                <div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-rapor-accent/10 text-rapor-accent">
                        <x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm leading-relaxed text-rapor-ink-primary">
                            {{ $actionLabels[$activity->action] ?? ucfirst($activity->action ?? 'Aktivitas') }}
                            @if ($activity->model_basename)
                                <span class="text-rapor-ink-secondary">pada {{ $activity->model_basename }}</span>
                            @endif
                        </p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <x-filament::badge color="gray" size="xs">{{ $activity->action ?? 'aktivitas' }}</x-filament::badge>
                            <span class="font-mono text-xs tabular-nums text-rapor-ink-secondary">
                                {{ $activity->created_at?->diffForHumans() ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-rapor-ink-secondary">Belum ada aktivitas yang tercatat.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

<x-filament-widgets::widget class="h-full">
    <x-filament::section
        class="h-full"
        heading="Pintasan Cepat"
        description="Akses cepat ke menu utama sistem"
        icon="heroicon-o-bolt"
        icon-color="primary"
    >
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($actions as $action)
                <a href="{{ $action['url'] }}"
                    class="group flex items-center gap-3 rounded-lg bg-rapor-surface-muted p-3.5 ring-1 ring-rapor-border transition hover:bg-rapor-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rapor-accent dark:bg-rapor-surface-muted dark:ring-rapor-border dark:hover:bg-rapor-surface">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-rapor-surface-muted text-rapor-accent dark:bg-rapor-surface-muted dark:text-rapor-accent">
                        <x-filament::icon :icon="$action['icon']" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-rapor-text dark:text-rapor-text">{{ $action['label'] }}</span>
                        <span class="mt-0.5 block truncate text-xs text-rapor-text-muted dark:text-rapor-text-muted">{{ $action['description'] }}</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-chevron-right"
                        class="h-4 w-4 shrink-0 text-rapor-text-muted transition group-hover:translate-x-0.5 dark:text-rapor-text-muted" />
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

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
                    class="group flex items-center gap-3 rounded-lg bg-gray-50/80 p-3.5 ring-1 ring-gray-950/5 transition hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-white/5 dark:ring-white/10 dark:hover:bg-white/10">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-950/50 dark:text-primary-400">
                        <x-filament::icon :icon="$action['icon']" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $action['label'] }}</span>
                        <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">{{ $action['description'] }}</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-chevron-right"
                        class="h-4 w-4 shrink-0 text-gray-400 transition group-hover:translate-x-0.5 dark:text-gray-500" />
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

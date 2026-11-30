<x-filament-widgets::widget>
    <x-filament::section class="h-full">
        <div class="mb-4 flex items-baseline justify-between gap-4">
            <h2 class="font-display text-lg font-semibold tracking-tight text-rapor-ink-primary">
                Populasi Pendidikan
            </h2>
            <p class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">
                Rekap terbaru
            </p>
        </div>

        <dl class="grid grid-cols-2 overflow-hidden rounded-lg bg-rapor-surface ring-1 ring-rapor-border sm:grid-cols-4">
            @foreach ($population as $item)
                <div @class([
                    'px-4 py-4 sm:px-5',
                    'border-b border-rapor-border sm:border-b-0' => $loop->iteration <= 2,
                    'border-r border-rapor-border' => $loop->iteration % 2 === 1,
                ])>
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-rapor-ink-secondary">
                        {{ $item['label'] }}
                    </dt>
                    <dd class="mt-2 font-mono text-2xl font-semibold tabular-nums text-rapor-ink-primary">
                        {{ $item['value'] }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-filament::section>
</x-filament-widgets::widget>

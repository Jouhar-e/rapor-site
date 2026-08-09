<x-filament-widgets::widget>
    <x-filament::section style="height: 100%;">

        <div style="overflow-x: auto;" class="border border-gray-200 dark:border-slate-700/60 rounded-lg">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; white-space: nowrap;">
                <thead>
                    <tr class="bg-gray-50 dark:bg-slate-800/80 border-b border-gray-200 dark:border-slate-700/60">
                        <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600;"
                            class="text-gray-600 dark:text-slate-300">#</th>
                        @foreach ($headers as $header)
                            <th style="padding: 0.75rem 1rem; text-align: left; font-weight: 600;"
                                class="text-gray-600 dark:text-slate-300">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $index => $row)
                        <tr style="border-bottom: 1px solid;"
                            class="border-gray-100 dark:border-slate-700/60 {{ $loop->even ? 'bg-gray-50/50 dark:bg-slate-800/40' : 'bg-white dark:bg-transparent' }}">
                            <td style="padding: 0.75rem 1rem;" class="text-gray-500 dark:text-slate-400">
                                {{ $index + 1 }}</td>
                            @foreach ($headers as $header)
                                <td style="padding: 0.75rem 1rem;" class="text-gray-900 dark:text-slate-200">
                                    {{ $row[$header] ?? '-' }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headers) + 1 }}" style="padding: 2rem; text-align: center;"
                                class="text-gray-400 dark:text-slate-500">
                                Tidak ada data untuk ditampilkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </x-filament::section>
</x-filament-widgets::widget>

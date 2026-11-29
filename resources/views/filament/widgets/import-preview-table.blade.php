<div class="fi-ta-ctn overflow-x-auto">
    <table class="fi-ta-table w-full text-sm">
        <thead class="bg-gray-50/80 dark:bg-white/5">
            <tr>
                <th class="px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">#</th>
                @foreach ($headers as $header)
                    <th class="px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200/70 dark:divide-white/10">
            @forelse ($data as $index => $row)
                <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2.5">
                        <x-filament::badge color="gray" size="sm">{{ $index + 1 }}</x-filament::badge>
                    </td>
                    @foreach ($headers as $header)
                        <td class="whitespace-nowrap px-3 py-2.5 text-gray-900 dark:text-gray-200">{{ $row[$header] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) + 1 }}" class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada data untuk ditampilkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Rekap Ekstrakurikuler"
        description="Pilih kelas, tahun ajaran, semester, atau ekstrakurikuler untuk menampilkan rekap." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

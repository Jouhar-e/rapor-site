<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Laporan"
        description="Pilih kriteria ekstrakurikuler yang akan ditampilkan." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

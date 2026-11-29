<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Laporan"
        description="Tentukan kriteria peserta didik yang akan ditampilkan." class="mb-6">
        {{ $this->form }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

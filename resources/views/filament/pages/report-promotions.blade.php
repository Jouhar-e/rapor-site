<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Laporan"
        description="Tentukan tahun ajaran dan kelas untuk melihat riwayat kenaikan." class="mb-6">
        {{ $this->form }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

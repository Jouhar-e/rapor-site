<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Laporan"
        description="Pilih kelas, tahun ajaran, dan semester untuk menyusun laporan nilai." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

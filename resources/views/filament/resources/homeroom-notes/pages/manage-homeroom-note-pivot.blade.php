<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Rekap Catatan Wali Kelas"
        description="Pilih kelas, tahun ajaran, dan semester untuk menampilkan catatan wali kelas." class="mb-6">
        {{ $this->filterForm }}
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

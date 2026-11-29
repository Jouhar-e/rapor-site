<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Filter Cetak Rapot"
        description="Pilih tahun ajaran, semester, kelas, bagian rapot, dan tanggal cetak." class="mb-6">
        {{ $this->form }}
    </x-filament::section>

    <x-filament::section icon="heroicon-o-users" heading="Peserta Didik"
        description="Pilih peserta didik lalu gunakan aksi Cetak Rapot.">
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>

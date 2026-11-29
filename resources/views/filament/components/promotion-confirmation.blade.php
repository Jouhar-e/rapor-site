@php
    $summary = $this->summary;
@endphp

<div class="space-y-6">
    @if (empty($summary))
        <x-filament::empty-state compact icon="heroicon-o-check-circle" heading="Belum ada data."
            description="Selesaikan semua langkah sebelumnya." />
    @else
        <x-filament::section heading="Ringkasan Kenaikan Kelas" icon="heroicon-o-academic-cap">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-filament::callout color="success" icon="heroicon-o-users"
                    :heading="(string) ($summary['total_learners'] ?? 0)" description="Warga Belajar Naik" />
                <x-filament::callout color="info" icon="heroicon-o-arrows-right-left"
                    :heading="(string) ($summary['total_mappings'] ?? 0)" description="Mapping Kelas" />
                <x-filament::callout color="warning" icon="heroicon-o-calendar"
                    :heading="(string) ($summary['source_year'] ?? '-')" description="Tahun Ajaran Sumber" />
                <x-filament::callout color="primary" icon="heroicon-o-academic-cap"
                    :heading="(string) ($summary['dest_year'] ?? '-')" description="Tahun Ajaran Tujuan" />
            </div>
        </x-filament::section>

        <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle" heading="Konfirmasi Tindakan">
            <x-slot name="description">
                Dengan menekan tombol "Konfirmasi &amp; Eksekusi", maka:
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Mapping kenaikan kelas akan disimpan.</li>
                    <li>Warga belajar akan dipindahkan ke kelas tujuan di tahun ajaran baru.</li>
                    <li>Tahun ajaran sumber akan <strong>diarsipkan</strong>.</li>
                    <li>Tahun ajaran tujuan akan <strong>diaktifkan</strong>.</li>
                </ul>
            </x-slot>
        </x-filament::callout>
    @endif
</div>

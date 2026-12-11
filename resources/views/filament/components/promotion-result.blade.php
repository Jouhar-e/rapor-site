@php
    $result = $this->executionResult;
@endphp

<x-filament::callout color="success" icon="heroicon-o-check-circle" heading="Kenaikan kelas berhasil diproses.">
    <x-slot name="description">
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge color="success">
                {{ $result['total_learners'] }} peserta didik diproses
            </x-filament::badge>
            <x-filament::badge color="info">
                {{ $result['total_mappings'] }} mapping kelas
            </x-filament::badge>
            <x-filament::badge color="gray">
                {{ $result['source_year'] }} → {{ $result['dest_year'] }}
            </x-filament::badge>
        </div>

        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
            Wizard sudah dikosongkan. Isi kembali tahun ajaran dan mapping untuk proses berikutnya.
        </p>
    </x-slot>
</x-filament::callout>

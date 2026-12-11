@props([
    'step' => 1,
    'uploadHeading' => 'Unggah Berkas Excel (.xlsx)',
    'uploadDescription' => 'Format .xlsx. Unduh template, isi, lalu unggah kembali.',
    'previewData' => [],
    'headers' => [],
    'previewKey' => 0,
    'importResult' => null,
])

<x-filament-panels::page>
    <div class="space-y-6">
        @if ((int) $step === 1)
            <x-filament::section icon="heroicon-o-cloud-arrow-up" :heading="$uploadHeading" :description="$uploadDescription">
                <x-slot name="afterHeader">
                    <x-filament::badge color="gray" size="sm">Langkah 1 dari 3</x-filament::badge>
                </x-slot>

                <form wire:submit="preview">
                    {{ $form }}

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-filament::button type="submit" icon="heroicon-o-eye">
                            Pratinjau
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        @endif

        @if ((int) $step === 2)
            <x-filament::section icon="heroicon-o-table-cells" heading="Pratinjau Data"
                description="10 baris pertama dari file yang diunggah.">
                <x-slot name="afterHeader">
                    <x-filament::badge color="primary" size="sm">Langkah 2 dari 3</x-filament::badge>
                </x-slot>

                @livewire(\App\Filament\Widgets\ImportPreviewTableWidget::class, [
                    'data' => $previewData,
                    'headers' => $headers,
                ], key('preview-'.$previewKey))

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <x-filament::button wire:click="executeImport" color="success" outlined icon="heroicon-o-arrow-up-tray">
                        Impor Data
                    </x-filament::button>
                    <x-filament::button wire:click="resetImport" color="gray" outlined>
                        Batal
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif

        @if ((int) $step === 3 && $importResult)
            @php
                $hasErrors = ! empty($importResult['errors']);
            @endphp

            <x-filament::callout
                :color="$hasErrors ? 'danger' : 'success'"
                :icon="$hasErrors ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle'"
                :heading="$hasErrors ? 'Impor selesai dengan kesalahan' : 'Impor selesai'"
            >
                <x-slot name="description">
                    {{ $importResult['imported'] }} baris baru, {{ $importResult['updated'] }} diperbarui,
                    {{ $importResult['skipped'] }} dilewati{{ $hasErrors ? ', '.count($importResult['errors']).' baris bermasalah' : '' }}.
                </x-slot>
            </x-filament::callout>

            @if ($hasErrors && ! empty($importResult['history_id']))
                <x-filament::button tag="a" color="success" outlined icon="heroicon-o-arrow-down-tray"
                    :href="route('import.errors', $importResult['history_id'])" target="_blank">
                    Unduh Rincian Kesalahan (XLSX)
                </x-filament::button>
            @endif

            @if ($hasErrors)
                <x-filament::section compact collapsible secondary heading="Rincian Kesalahan"
                    :description="count($importResult['errors']).' baris perlu diperiksa.'">
                    <div class="fi-ta-ctn overflow-x-auto">
                        <table class="fi-ta-table w-full text-sm">
                            <thead class="bg-gray-50/80 dark:bg-white/5">
                                <tr>
                                    <th
                                        class="px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Baris</th>
                                    <th
                                        class="px-3 py-2.5 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        Kesalahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200/70 dark:divide-white/10">
                                @foreach ($importResult['errors'] as $error)
                                    <tr>
                                        <td class="px-3 py-2.5 font-mono text-xs text-gray-500 dark:text-gray-400">
                                            {{ $error['row'] }}
                                        </td>
                                        <td class="px-3 py-2.5 text-danger-600 dark:text-danger-400">
                                            @foreach ($error['errors'] as $fieldErrors)
                                                @foreach ($fieldErrors as $message)
                                                    <div>{{ $message }}</div>
                                                @endforeach
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            <x-filament::button wire:click="resetImport" color="gray" outlined icon="heroicon-o-arrow-left">
                Kembali ke Unggah Berkas
            </x-filament::button>
        @endif

        <x-filament::section icon="heroicon-o-clock" heading="Riwayat Impor"
            description="Daftar proses impor yang pernah dijalankan.">
            {{ $history }}
        </x-filament::section>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="space-y-6">
        @if ($step === 1)
            <x-filament::section icon="heroicon-o-cloud-arrow-up" heading="Upload File Backup"
                description="Pilih file .sql hasil backup untuk direstore ke database.">
                <x-slot name="afterHeader">
                    <x-filament::badge color="gray" size="sm">Langkah 1 dari 3</x-filament::badge>
                </x-slot>

                <form wire:submit="preview">
                    {{ $this->form }}

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-filament::button type="submit" icon="heroicon-o-eye">
                            Preview File
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        @endif

        @if ($step === 2 && $fileInfo)
            <x-filament::section icon="heroicon-o-document-magnifying-glass" heading="Konfirmasi Restore"
                description="Periksa kembali detail file backup sebelum melakukan proses pemulihan data.">
                <x-slot name="afterHeader">
                    <x-filament::badge color="warning" size="sm">Langkah 2 dari 3</x-filament::badge>
                </x-slot>

                <div class="fi-ta-ctn overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                    <dl class="divide-y divide-gray-200/70 dark:divide-white/10">
                        <div class="grid grid-cols-1 gap-1 bg-gray-50/80 px-4 py-3 dark:bg-white/5 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Nama File</dt>
                            <dd class="break-all text-sm text-gray-950 dark:text-white">{{ $fileInfo['name'] }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-1 px-4 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Ukuran</dt>
                            <dd class="text-sm text-gray-950 dark:text-white">{{ $fileInfo['size_formatted'] }}</dd>
                        </div>
                        <div class="grid grid-cols-1 gap-1 bg-gray-50/80 px-4 py-3 dark:bg-white/5 sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Diupload Tanggal</dt>
                            <dd class="text-sm text-gray-950 dark:text-white">{{ $fileInfo['uploaded_at'] }}</dd>
                        </div>
                    </dl>
                </div>

                <x-filament::callout class="mt-6" color="danger" icon="heroicon-o-exclamation-triangle"
                    heading="Peringatan Kritis!"
                    description="Semua data saat ini akan diganti dan ditimpa dengan data dari file backup ini. Tindakan ini tidak dapat dibatalkan. Pastikan Anda telah memilih file yang benar." />

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <x-filament::button wire:click="executeRestore" color="warning" icon="heroicon-o-arrow-path">
                        Ya, Restore Data Sekarang
                    </x-filament::button>
                    <x-filament::button wire:click="resetRestore" color="gray" outlined>
                        Batal
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif

        @if ($step === 3 && $restoreResult)
            <x-filament::section icon="heroicon-o-check-circle" heading="Hasil Restore">
                <x-filament::callout
                    :color="$restoreResult['success'] ? 'success' : 'danger'"
                    :icon="$restoreResult['success'] ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'"
                    :heading="$restoreResult['success'] ? 'Restore Berhasil Diselesaikan' : 'Restore Gagal'"
                >
                    <x-slot name="description">
                        @if ($restoreResult['success'])
                            Database Anda telah berhasil dipulihkan dari file <strong>{{ $restoreResult['filename'] }}</strong>.
                        @else
                            Terjadi kesalahan: {{ $restoreResult['error'] }}
                        @endif
                    </x-slot>
                </x-filament::callout>

                <div class="mt-6">
                    <x-filament::button wire:click="resetRestore" color="primary" icon="heroicon-o-arrow-left">
                        Kembali ke Menu Awal
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif

        <x-filament::section icon="heroicon-o-clock" heading="Riwayat Backup Database"
            description="Pulihkan database dari backup yang tersedia.">
            {{ $this->table }}
        </x-filament::section>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>

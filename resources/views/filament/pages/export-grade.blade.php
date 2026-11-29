<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-arrow-down-tray" heading="Ekspor Nilai"
        description="Pilih tahun ajaran, semester, dan mata pelajaran yang akan diekspor.">
        <form wire:submit="export">
            {{ $this->form }}

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-o-arrow-down-tray">
                    Download Excel
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>

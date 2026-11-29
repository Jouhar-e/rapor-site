<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-cog-6-tooth" heading="Pengaturan Penilaian"
        description="Sesuaikan predikat dan ambang batas nilai yang digunakan sistem.">
        <form wire:submit="save">
            {{ $this->form }}

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    Simpan
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-panels::page>

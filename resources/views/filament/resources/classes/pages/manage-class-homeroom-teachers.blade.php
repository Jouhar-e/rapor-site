<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Wali Kelas - {{ $class->name }}
        </x-slot>
        <x-slot name="description">
            Kelola wali kelas untuk setiap tahun ajaran pada kelas ini.
        </x-slot>
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>

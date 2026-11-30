<x-filament-panels::page>
    @if ($this->executionResult)
        <div class="mb-6">
            @include('filament.components.promotion-result')
        </div>
    @endif

    <form wire:submit="save">
        {{ $this->form }}
    </form>
</x-filament-panels::page>

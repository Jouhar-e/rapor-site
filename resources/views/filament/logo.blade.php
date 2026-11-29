@php
    $school ??= null;
    $logoBase64 ??= null;
@endphp

<div class="flex min-w-0 items-center gap-3">
    @if ($logoBase64)
        <img src="{{ $logoBase64 }}" alt="Logo {{ $school?->name ?? 'Sekolah' }}"
            class="h-9 w-9 shrink-0 rounded-lg object-cover ring-1 ring-gray-950/10 dark:ring-white/10" />
    @else
        <div
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-500 text-white ring-1 ring-primary-600/20 dark:ring-white/10">
            <x-filament::icon icon="heroicon-o-building-library" class="h-5 w-5" />
        </div>
    @endif

    <span class="truncate text-lg font-bold tracking-tight text-gray-950 dark:text-white">
        {{ $school?->name ?? config('app.name', 'Dashboard Panel') }}
    </span>
</div>

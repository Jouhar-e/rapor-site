@php
    $previewData = $this->previewData;
@endphp

<div class="space-y-6">
    @if (empty($previewData))
        <x-filament::empty-state compact icon="heroicon-o-eye" heading="Belum ada data review."
            description="Selesaikan mapping kelas terlebih dahulu." />
    @else
        @php
            $total = collect($previewData)->sum('count');
            $bulkOutcomes = \App\Models\PromotionMapping::statusLabels();
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-filament::callout color="success" icon="heroicon-o-users" :heading="(string) $total"
                description="Total Warga Belajar" />
            <x-filament::callout color="info" icon="heroicon-o-arrows-right-left" :heading="(string) count($previewData)"
                description="Mapping Kelas" />
            <x-filament::callout color="primary" icon="heroicon-o-calendar"
                :heading="($this->summary['source_year'] ?? '-').' → '.($this->summary['dest_year'] ?? '-')"
                description="Tahun Ajaran" />
        </div>

        <x-filament::section compact heading="Tindakan massal untuk peserta didik terpilih">
            <div class="flex flex-wrap items-end gap-3">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model="bulkOutcome">
                        @foreach ($bulkOutcomes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::button
                    color="primary"
                    icon="heroicon-o-check"
                    wire:click="applyBulkOutcome"
                    :disabled="empty($this->selectedLearnerIds)"
                >
                    Terapkan ke Pilihan
                </x-filament::button>
                <span class="text-sm text-gray-500 dark:text-gray-400">
                    Pilih peserta didik pada daftar di bawah terlebih dahulu.
                </span>
            </div>
        </x-filament::section>

        @foreach ($previewData as $item)
            <x-filament::section compact>
                <x-slot name="heading">
                    <span class="flex flex-wrap items-center gap-2">
                        <x-filament::badge color="info">{{ $item['source_class']->name }}</x-filament::badge>
                        <x-filament::icon icon="heroicon-o-arrow-right" class="h-4 w-4 text-gray-400" />
                        <x-filament::badge color="success">{{ $item['destination_class']?->name ?? 'Tanpa kelas tujuan' }}</x-filament::badge>
                    </span>
                </x-slot>
                <x-slot name="description">Pemetaan kenaikan kelas</x-slot>
                <x-slot name="afterHeader">
                    <x-filament::badge color="gray">
                        {{ $item['count'] }} Warga Belajar
                    </x-filament::badge>
                </x-slot>

                @if ($item['count'] > 0)
                    <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                        <table class="fi-ta-table w-full min-w-[32rem] text-sm">
                            <thead class="bg-gray-50/80 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-white/5 dark:text-gray-400">
                                <tr>
                                    <th class="px-3 py-2.5 text-start">Pilih</th>
                                    <th class="px-3 py-2.5 text-start">NIS</th>
                                    <th class="px-3 py-2.5 text-start">Nama</th>
                                    <th class="px-3 py-2.5 text-start">Program</th>
                                    <th class="px-3 py-2.5 text-start">Status Hasil</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-white/10 dark:bg-gray-900">
                                @foreach ($item['learners'] as $learner)
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="checkbox"
                                                value="{{ $learner->id }}"
                                                wire:model.live="selectedLearnerIds"
                                                aria-label="Pilih {{ $learner->name }}"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                            >
                                        </td>
                                        <td class="px-3 py-2.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $learner->nis ?? '-' }}</td>
                                        <td class="px-3 py-2.5 font-medium text-gray-950 dark:text-white">{{ $learner->name }}</td>
                                        <td class="px-3 py-2.5">
                                            <x-filament::badge color="gray" size="sm">{{ $learner->program?->name ?? '-' }}</x-filament::badge>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model.live="learnerDecisions.{{ $learner->id }}">
                                                    @foreach ($item['status_options'] as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-filament::empty-state compact icon="heroicon-o-user-group" heading="Tidak ada warga belajar aktif di kelas ini." />
                @endif
            </x-filament::section>
        @endforeach
    @endif
</div>

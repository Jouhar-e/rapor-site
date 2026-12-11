<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-funnel" heading="Atur Peserta Didik - {{ $class->name }}"
        description="Seret peserta didik antar panel atau gunakan pilihan massal." class="mb-6">
        <div class="space-y-2">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Tahun Ajaran</span>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="academic_year_id">
                    <option value="">-- Pilih Tahun Ajaran --</option>
                    @foreach ($academicYears as $ay)
                        <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </x-filament::section>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2" x-data="sortableLists()">
        <x-filament::section class="h-full" icon="heroicon-o-check-circle" heading="Terdaftar di Kelas">
            <x-slot name="afterHeader">
                <x-filament::badge color="success" size="sm">{{ $this->getClassCount() }} / {{ $classCapacity }}</x-filament::badge>
            </x-slot>

            @php
                $capPct = min($this->getCapacityPercent(), 100);
                $capBarClass = match ($this->getCapacityColor()) {
                    'danger' => 'bg-danger-500',
                    'warning' => 'bg-warning-500',
                    default => 'bg-success-500',
                };
            @endphp

            <div class="mb-4 flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                    <div class="h-full rounded-full {{ $capBarClass }} transition-[width] duration-300"
                        style="width: {{ $capPct }}%"></div>
                </div>
                <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ $this->getCapacityPercent() }}%</span>
            </div>

            <x-filament::input.wrapper class="mb-4" prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input wire:model.live.debounce.300ms="searchRegistered" type="search"
                    placeholder="Cari terdaftar..." />
            </x-filament::input.wrapper>

            @if (count($selectedRegistered) > 0)
                <div
                    class="mb-4 flex flex-wrap items-center gap-2 rounded-lg bg-danger-50/80 p-3 ring-1 ring-danger-200/70 dark:bg-danger-950/50 dark:ring-danger-800/50">
                    <x-filament::badge color="danger" size="sm">{{ count($selectedRegistered) }} terpilih</x-filament::badge>
                    <x-filament::button size="xs" color="danger" wire:click="removeMultipleFromClass"
                        wire:confirm="Keluarkan {{ count($selectedRegistered) }} peserta terpilih?" class="ms-auto">
                        Keluarkan Terpilih
                    </x-filament::button>
                    <x-filament::button size="xs" color="danger" outlined wire:click="clearClass"
                        wire:confirm="Kosongkan semua peserta dari kelas ini (kecuali yang sudah memiliki nilai)?">
                        Kosongkan Kelas
                    </x-filament::button>
                </div>
            @endif

            <div wire:key="registered-{{ $class->id }}" x-ref="registeredList"
                class="flex min-h-[26rem] max-h-[37.5rem] flex-col gap-1.5 overflow-y-auto rounded-lg bg-gray-50/80 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <label class="flex items-center gap-2 px-1 text-xs text-gray-500 dark:text-gray-400">
                    <x-filament::input.checkbox class="sortable-ignore" wire:click="selectAllRegistered"
                        @checked(count($selectedRegistered) === count($registeredLearners) && $registeredLearners->isNotEmpty()) />
                    Pilih Semua
                </label>

                @forelse ($registeredLearners as $item)
                    @php $isLocked = in_array($item->learner_id, $lockedLearnerIds, true); @endphp
                    <div wire:key="cl-{{ $item->id }}" data-clid="{{ $item->id }}"
                        data-lid="{{ $item->learner_id }}"
                        @class([
                            'flex items-center gap-3 rounded-lg p-3 ring-1',
                            'bg-danger-50/80 ring-danger-200/70 dark:bg-danger-950/50 dark:ring-danger-800/50' => $isLocked,
                            'bg-white ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10' => ! $isLocked,
                        ])>
                        <x-filament::input.checkbox class="sortable-ignore shrink-0" wire:model.live="selectedRegistered"
                            value="{{ $item->id }}" />
                        <x-filament::icon icon="heroicon-o-bars-3"
                            class="h-4 w-4 shrink-0 text-gray-400 dark:text-gray-500" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ $item->learner->name }}
                                </p>
                                @if ($isLocked)
                                    <x-filament::badge color="danger" size="xs" icon="heroicon-o-lock-closed">
                                        Memiliki nilai
                                    </x-filament::badge>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">NIS: {{ $item->learner->nis }}</p>
                        </div>
                        @if (! $isLocked)
                            <button type="button" class="sortable-ignore shrink-0 rounded-md p-1 text-danger-500 transition hover:bg-danger-50 dark:text-danger-400 dark:hover:bg-danger-950/50"
                                wire:click="removeFromClass({{ $item->id }})"
                                wire:confirm="Keluarkan {{ $item->learner->name }} dari kelas?"
                                title="Keluarkan">
                                <x-filament::icon icon="heroicon-o-x-mark" class="h-4 w-4" />
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="flex min-h-64 flex-1 flex-col items-center justify-center text-gray-400 dark:text-gray-500">
                        <x-filament::icon icon="heroicon-o-users" class="mb-2 h-10 w-10" />
                        <p class="text-sm">Belum ada peserta didik</p>
                        <p class="text-xs">Seret dari panel kanan atau gunakan tombol</p>
                    </div>
                @endforelse
            </div>
        </x-filament::section>

        <x-filament::section class="h-full" icon="heroicon-o-users" heading="Semua Peserta Didik">
            <x-slot name="afterHeader">
                <x-filament::badge color="gray" size="sm">{{ $unregisteredLearners->count() }}</x-filament::badge>
            </x-slot>

            <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="filterProgram">
                        <option value="">Semua Program</option>
                        @foreach ($programOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="filterGender">
                        <option value="">Semua Gender</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="filterPreviousClass">
                        <option value="">Semua Kelas Sebelumnya</option>
                        @foreach ($this->previousClassOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>

            <x-filament::input.wrapper class="mb-4" prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input wire:model.live.debounce.300ms="searchAvailable" type="search"
                    placeholder="Cari nama atau NIS..." />
            </x-filament::input.wrapper>

            @if (count($selectedAvailable) > 0)
                <div
                    class="mb-4 flex flex-wrap items-center gap-2 rounded-lg bg-success-50/80 p-3 ring-1 ring-success-200/70 dark:bg-success-950/50 dark:ring-success-800/50">
                    <x-filament::badge color="success" size="sm">{{ count($selectedAvailable) }} terpilih</x-filament::badge>
                    <x-filament::button size="xs" color="success" wire:click="addMultipleToClass" class="ms-auto">
                        Pindahkan Terpilih
                    </x-filament::button>
                </div>
            @endif

            <div wire:key="available-{{ $class->id }}" x-ref="availableList"
                class="flex min-h-[26rem] max-h-[37.5rem] flex-col gap-1.5 overflow-y-auto rounded-lg bg-gray-50/80 p-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                <div class="flex flex-wrap items-center gap-2 px-1">
                    <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <x-filament::input.checkbox class="sortable-ignore" wire:click="selectAllAvailable"
                            @checked(count($selectedAvailable) === count($unregisteredLearners) && $unregisteredLearners->isNotEmpty()) />
                        Pilih Semua
                    </label>
                    <x-filament::button size="xs" color="gray" outlined class="sortable-ignore ms-auto"
                        wire:click="moveAllFiltered"
                        wire:confirm="Pindahkan semua peserta yang cocok dengan filter ke kelas ini?">
                        Pindahkan Semua Filter
                    </x-filament::button>
                </div>

                @forelse ($unregisteredLearners as $learner)
                    @php $prevClass = $previousClassMap[$learner->id] ?? '-'; @endphp
                    <div wire:key="l-{{ $learner->id }}" data-lid="{{ $learner->id }}"
                        class="flex items-center gap-3 rounded-lg bg-white p-3 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <x-filament::input.checkbox class="sortable-ignore shrink-0" wire:model.live="selectedAvailable"
                            value="{{ $learner->id }}" />
                        <x-filament::icon icon="heroicon-o-bars-3"
                            class="h-4 w-4 shrink-0 text-gray-400 dark:text-gray-500" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $learner->name }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                <span class="text-xs text-gray-500 dark:text-gray-400">NIS: {{ $learner->nis }}</span>
                                <x-filament::badge color="gray" size="xs">
                                    {{ $learner->gender === 'L' ? 'L' : 'P' }}
                                </x-filament::badge>
                                @if ($learner->program)
                                    <x-filament::badge color="info" size="xs">
                                        {{ $learner->program->code ?? $learner->program->name }}
                                    </x-filament::badge>
                                @endif
                                @if ($prevClass !== '-')
                                    <x-filament::badge color="gray" size="xs">
                                        Sebelumnya: {{ str($prevClass)->limit(20) }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex min-h-64 flex-1 flex-col items-center justify-center text-gray-400 dark:text-gray-500">
                        <x-filament::icon icon="heroicon-o-check-circle" class="mb-2 h-10 w-10" />
                        <p class="text-sm">Semua peserta sudah terdaftar</p>
                        <p class="text-xs">Atur ulang filter untuk mencari peserta lain</p>
                    </div>
                @endforelse

                @if ($hasMoreAvailable)
                    <div class="sortable-ignore px-1 pb-1 pt-2 text-center">
                        <x-filament::button size="sm" color="gray" outlined wire:click="loadMore"
                            wire:loading.attr="disabled">
                            <span wire:loading.remove>Muat Lebih Banyak</span>
                            <span wire:loading>Memuat...</span>
                        </x-filament::button>
                    </div>
                @endif
            </div>
        </x-filament::section>
    </div>

    @pushOnce('scripts')
        <script defer src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
        <script>
            function sortableLists() {
                return {
                    registeredSortable: null,
                    availableSortable: null,
                    isLoading: false,

                    init() {
                        if (typeof Sortable !== 'undefined') {
                            this.initSortable();
                        } else {
                            window.addEventListener('DOMContentLoaded', () => this.initSortable(), { once: true });
                        }
                    },

                    destroy() {
                        this.destroySortable();
                    },

                    initSortable() {
                        if (typeof Sortable === 'undefined') {
                            return;
                        }

                        this.destroySortable();

                        const self = this;
                        const options = {
                            group: {
                                name: 'learners',
                                pull: true,
                                put: true,
                            },
                            animation: 200,
                            filter: '.sortable-ignore',
                            onEnd(evt) {
                                if (self.isLoading || evt.from === evt.to) {
                                    return;
                                }

                                const clid = evt.item.dataset.clid;
                                const lid = evt.item.dataset.lid;

                                if (!clid && !lid) {
                                    return;
                                }

                                self.isLoading = true;

                                if (clid) {
                                    @this.removeFromClass(parseInt(clid)).then(() => {
                                        self.isLoading = false;
                                    }).catch(() => {
                                        self.isLoading = false;
                                    });
                                } else if (lid) {
                                    @this.addToClass(parseInt(lid)).then(() => {
                                        self.isLoading = false;
                                    }).catch(() => {
                                        self.isLoading = false;
                                    });
                                }
                            },
                        };

                        const registeredList = this.$refs.registeredList;
                        const availableList = this.$refs.availableList;

                        if (registeredList) {
                            this.registeredSortable = new Sortable(registeredList, options);
                        }
                        if (availableList) {
                            this.availableSortable = new Sortable(availableList, options);
                        }
                    },

                    destroySortable() {
                        if (this.registeredSortable) {
                            this.registeredSortable.destroy();
                            this.registeredSortable = null;
                        }
                        if (this.availableSortable) {
                            this.availableSortable.destroy();
                            this.availableSortable = null;
                        }
                    },
                };
            }
        </script>
    @endpushOnce
</x-filament-panels::page>

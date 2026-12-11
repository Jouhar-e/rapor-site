<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\PromotionMapping;
use App\Services\PromotionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;

class PromotionWizard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 8;

    protected static ?string $title = 'Kenaikan Kelas';

    protected ?string $heading = 'Kenaikan Kelas';

    protected string $view = 'filament.pages.promotion-wizard';

    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.dashboard') => 'Beranda',
            'Akademik',
            'Kenaikan Kelas',
        ];
    }

    public function applyBulkOutcome(): void
    {
        $service = app(PromotionService::class);
        $updated = 0;

        foreach ($this->previewData as $mapping) {
            foreach ($mapping['learners'] as $learner) {
                if (! in_array((string) $learner->id, array_map('strval', $this->selectedLearnerIds), true)
                    && ! in_array($learner->id, $this->selectedLearnerIds, true)) {
                    continue;
                }

                if (array_key_exists($this->bulkOutcome, $mapping['status_options'])) {
                    $this->learnerDecisions[$learner->id] = $this->bulkOutcome;
                    $updated++;
                }
            }
        }

        if ($updated === 0) {
            Notification::make()
                ->warning()
                ->title('Tidak ada pilihan yang diperbarui')
                ->body('Pilih peserta didik dan status yang sesuai dengan kelas sumber.')
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Status peserta didik diperbarui')
            ->body("Status {$updated} peserta didik terpilih telah diperbarui.")
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->outlined()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => url('/admin'))
                ->color('gray'),
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public ?array $data = [];

    public array $previewData = [];

    public array $summary = [];

    public array $executionResult = [];

    public array $learnerDecisions = [];

    public array $selectedLearnerIds = [];

    public string $bulkOutcome = PromotionMapping::STATUS_PROMOTED;

    public function mount(): void
    {
        $this->form->fill([
            'mappings' => [],
            'activate_target_year' => true,
            'archive_source_year' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Tahun Ajaran')
                        ->icon('heroicon-o-calendar')
                        ->columns(2)
                        ->schema([
                            Select::make('source_academic_year_id')
                                ->label('Tahun Ajaran Sumber')
                                ->options(fn (): array => AcademicYear::query()
                                    ->orderByDesc('name')
                                    ->pluck('name', 'id')
                                    ->toArray())
                                ->required()
                                ->reactive()
                                ->afterStateUpdated(function (callable $set, $state): void {
                                    $year = $state ? AcademicYear::find($state) : null;
                                    $mappings = $year
                                        ? app(PromotionService::class)->suggestMappings($year)
                                        : [];
                                    $existingMappings = $year
                                        ? PromotionMapping::query()
                                            ->where('academic_year_id', $year->id)
                                            ->whereNull('promoted_at')
                                            ->get(['source_class_id', 'destination_class_id'])
                                            ->keyBy('source_class_id')
                                        : collect();

                                    $mappings = collect($mappings)
                                        ->map(function (array $mapping) use ($existingMappings): array {
                                            $existing = $existingMappings->get($mapping['source_class_id']);

                                            return $existing
                                                ? [...$mapping, 'destination_class_id' => $existing->destination_class_id]
                                                : $mapping;
                                        })
                                        ->all();

                                    $set('mappings', $mappings);
                                    $this->learnerDecisions = [];
                                    $this->selectedLearnerIds = [];
                                }),
                            Select::make('year_option')
                                ->label('Opsi Tahun Ajaran Tujuan')
                                ->options([
                                    'existing' => 'Pilih Tahun Ajaran yang Ada',
                                    'new' => 'Buat Tahun Ajaran Baru',
                                ])
                                ->required()
                                ->reactive()
                                ->afterStateUpdated(function (callable $set): void {
                                    $set('dest_academic_year_id', null);
                                }),
                            Select::make('dest_academic_year_id')
                                ->label('Tahun Ajaran Tujuan')
                                ->options(fn (callable $get): array => $get('source_academic_year_id')
                                    ? AcademicYear::where('id', '!=', $get('source_academic_year_id'))
                                        ->orderByDesc('name')
                                        ->pluck('name', 'id')
                                        ->toArray()
                                    : [])
                                ->visible(fn (callable $get): bool => $get('year_option') === 'existing')
                                ->required(fn (callable $get): bool => $get('year_option') === 'existing')
                                ->reactive(),
                            Grid::make()
                                ->visible(fn (callable $get): bool => $get('year_option') === 'new')
                                ->schema([
                                    TextInput::make('new_year_name')
                                        ->label('Nama Tahun Ajaran Baru')
                                        ->placeholder('Contoh: 2026/2027')
                                        ->required(fn (callable $get): bool => $get('year_option') === 'new'),
                                    DatePicker::make('new_year_start_date')
                                        ->label('Tanggal Mulai')
                                        ->required(fn (callable $get): bool => $get('year_option') === 'new'),
                                    DatePicker::make('new_year_end_date')
                                        ->label('Tanggal Selesai')
                                        ->after('new_year_start_date')
                                        ->required(fn (callable $get): bool => $get('year_option') === 'new'),
                                ])->columns(2),
                        ]),
                    Step::make('Mapping Kelas')
                        ->icon('heroicon-o-arrows-right-left')
                        ->afterValidation(function (): void {
                            $this->generatePreview();
                        })
                        ->schema([
                            Repeater::make('mappings')
                                ->label('')
                                ->schema([
                                    Select::make('source_class_id')
                                        ->label('Kelas Sumber')
                                        ->options(fn (callable $get): array => $this->getSourceClassOptions(
                                            $get('../../source_academic_year_id')
                                        ))
                                        ->required()
                                        ->reactive()
                                        ->distinct()
                                        ->afterStateUpdated(function (callable $set, $state): void {
                                            $sourceClass = $state ? Classes::find($state) : null;
                                            $set(
                                                'destination_class_id',
                                                $sourceClass
                                                    ? app(PromotionService::class)->suggestDestinationClass($sourceClass)?->id
                                                    : null,
                                            );
                                        })
                                        ->disableOptionWhen(fn (string $value, callable $get): bool => collect($get('../../mappings') ?? [])
                                            ->where('source_class_id', $value)
                                            ->count() > 1),
                                    Select::make('destination_class_id')
                                        ->label('Kelas Tujuan')
                                        ->options(fn (callable $get): array => $this->getDestinationClassOptions(
                                            $get('../../dest_academic_year_id'),
                                            $get('../source_class_id'),
                                        ))
                                        ->required(fn (callable $get): bool => $this->isDestinationRequired(
                                            $get('../source_class_id')
                                        )),
                                ])
                                ->columns(2)
                                ->defaultItems(0)
                                ->addActionLabel('Tambah Mapping Kelas'),
                        ]),
                    Step::make('Tinjauan')
                        ->icon('heroicon-o-eye')
                        ->schema([
                            View::make('filament.components.promotion-review'),
                        ]),
                    Step::make('Konfirmasi')
                        ->icon('heroicon-o-check-circle')
                        ->schema([
                            Toggle::make('activate_target_year')
                                ->label('Aktifkan tahun ajaran tujuan')
                                ->default(true)
                                ->live(),
                            Toggle::make('archive_source_year')
                                ->label('Arsipkan tahun ajaran sumber setelah eksekusi')
                                ->helperText('Biarkan tidak dicentang jika masih ada kelas lain yang belum dinaikkan/diluluskan.')
                                ->default(false)
                                ->live(),
                            View::make('filament.components.promotion-confirmation'),
                        ]),
                ])
                    ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                        <x-filament::button
                            type="submit"
                            size="lg"
                            color="primary"
                            icon="heroicon-o-check-circle"
                        >
                            Konfirmasi & Eksekusi
                        </x-filament::button>
                    BLADE)))
                    ->nextAction(
                        fn (Action $action): Action => $action->label('Lanjut'),
                    )
                    ->previousAction(
                        fn (Action $action): Action => $action->label('Kembali'),
                    ),
            ])
            ->statePath('data');
    }

    public function getSourceClassOptions(?int $academicYearId): array
    {
        if (! $academicYearId) {
            return [];
        }

        $year = AcademicYear::find($academicYearId);

        if (! $year) {
            return [];
        }

        return app(PromotionService::class)
            ->getActiveClasses($year)
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getDestinationClassOptions(?int $academicYearId, ?int $sourceClassId = null): array
    {
        $sourceClass = $sourceClassId ? Classes::find($sourceClassId) : null;
        $programId = $sourceClass
            ? app(PromotionService::class)->destinationProgramFor($sourceClass)?->id
            : null;

        if ($sourceClass && ! $programId) {
            return [];
        }

        return Classes::query()
            ->when($programId, fn ($query) => $query->where('program_id', $programId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function generatePreview(): void
    {
        $data = $this->form->getState();
        $service = app(PromotionService::class);

        $preview = [];
        $totalLearners = 0;

        foreach (($data['mappings'] ?? []) as $mapping) {
            $sourceClass = Classes::find($mapping['source_class_id']);
            $destClass = filled($mapping['destination_class_id'] ?? null)
                ? Classes::find($mapping['destination_class_id'])
                : null;

            if (! $sourceClass) {
                continue;
            }

            $candidates = $service->getPromotionCandidates($sourceClass, AcademicYear::find($data['source_academic_year_id']));
            $count = $candidates->count();
            $totalLearners += $count;

            foreach ($candidates as $learner) {
                $this->learnerDecisions[$learner->id] ??= $service->defaultOutcome($sourceClass);
            }

            $preview[] = [
                'source_class' => $sourceClass,
                'destination_class' => $destClass,
                'learners' => $candidates,
                'count' => $count,
                'status_options' => $service->outcomeOptions($sourceClass),
            ];
        }

        $this->previewData = $preview;
        $this->summary = [
            'total_learners' => $totalLearners,
            'total_mappings' => count($preview),
            'source_year' => AcademicYear::find($data['source_academic_year_id'])?->name,
            'dest_year' => $this->getDestYearName($data),
        ];
    }

    protected function getDestYearName(array $data): string
    {
        if ($data['year_option'] === 'existing' && $data['dest_academic_year_id']) {
            return AcademicYear::find($data['dest_academic_year_id'])?->name ?? '-';
        }

        return $data['new_year_name'] ?? '-';
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $mappings = collect($data['mappings'] ?? [])
            ->filter(fn (array $mapping): bool => filled($mapping['source_class_id'] ?? null))
            ->values();

        $sourceYear = AcademicYear::find($data['source_academic_year_id'] ?? null);

        if (! $sourceYear) {
            $this->notifyFailure('Tahun ajaran sumber tidak ditemukan. Ulangi dari awal.');

            return;
        }

        if ($mappings->isEmpty()) {
            $this->notifyFailure('Tambahkan minimal satu mapping kelas sebelum mengeksekusi kenaikan kelas.');

            return;
        }

        if ($this->hasInvalidDestinationYear($data)) {
            return;
        }

        $service = app(PromotionService::class);

        try {
            $result = DB::transaction(function () use ($data, $sourceYear, $mappings, $service): array {
                $destYear = $this->resolveDestinationYear($data);

                $submittedKeys = $mappings->map(fn (array $mapping): string => $mapping['source_class_id'].'-'.$mapping['destination_class_id']);

                PromotionMapping::where('academic_year_id', $sourceYear->id)
                    ->whereNull('promoted_at')
                    ->get()
                    ->each(function (PromotionMapping $mapping) use ($submittedKeys): void {
                        $key = $mapping->source_class_id.'-'.$mapping->destination_class_id;
                        if (! $submittedKeys->contains($key)) {
                            $mapping->delete();
                        }
                    });

                foreach ($mappings as $mapping) {
                    PromotionMapping::firstOrCreate([
                        'source_class_id' => $mapping['source_class_id'],
                        'destination_class_id' => $mapping['destination_class_id'],
                        'academic_year_id' => $sourceYear->id,
                    ]);
                }

                $promotions = $service->executePromotions(
                    $sourceYear,
                    $destYear,
                    $this->learnerDecisions,
                    (bool) ($data['activate_target_year'] ?? true),
                    (bool) ($data['archive_source_year'] ?? false),
                );

                return [
                    'destYear' => $destYear,
                    'promotions' => $promotions,
                ];
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->notifyFailure('Terjadi kesalahan saat memproses kenaikan kelas. '.$exception->getMessage());

            return;
        }

        $destYear = $result['destYear'];
        $totalLearners = collect($result['promotions'])->sum('count');
        $totalMappings = count($result['promotions']);

        $this->executionResult = [
            'total_learners' => $totalLearners,
            'total_mappings' => $totalMappings,
            'source_year' => $sourceYear->name,
            'dest_year' => $destYear->name,
        ];

        Notification::make()
            ->success()
            ->title('Kenaikan kelas berhasil diproses.')
            ->body(sprintf(
                '%d warga belajar diproses dari %s ke %s.',
                $totalLearners,
                $sourceYear->name,
                $destYear->name,
            ))
            ->send();

        $this->previewData = [];
        $this->summary = [];
        $this->learnerDecisions = [];
        $this->selectedLearnerIds = [];
        $this->bulkOutcome = PromotionMapping::STATUS_PROMOTED;
        $this->form->fill([
            'mappings' => [],
            'activate_target_year' => true,
            'archive_source_year' => false,
        ]);
    }

    protected function hasInvalidDestinationYear(array $data): bool
    {
        if (($data['year_option'] ?? null) === 'new') {
            if (
                blank($data['new_year_name'] ?? null)
                || blank($data['new_year_start_date'] ?? null)
                || blank($data['new_year_end_date'] ?? null)
            ) {
                $this->notifyFailure('Lengkapi nama dan rentang tanggal tahun ajaran baru.');

                return true;
            }

            return false;
        }

        if (! AcademicYear::find($data['dest_academic_year_id'] ?? null)) {
            $this->notifyFailure('Tahun ajaran tujuan tidak ditemukan. Pilih tahun ajaran lain atau buat yang baru.');

            return true;
        }

        return false;
    }

    protected function resolveDestinationYear(array $data): AcademicYear
    {
        if (($data['year_option'] ?? null) === 'new') {
            return AcademicYear::create([
                'name' => $data['new_year_name'],
                'start_date' => $data['new_year_start_date'],
                'end_date' => $data['new_year_end_date'],
                'is_active' => false,
                'is_archived' => false,
            ]);
        }

        return AcademicYear::findOrFail($data['dest_academic_year_id']);
    }

    protected function isDestinationRequired(?int $sourceClassId): bool
    {
        $sourceClass = $sourceClassId ? Classes::find($sourceClassId) : null;

        return $sourceClass
            ? app(PromotionService::class)->requiresDestinationClass($sourceClass)
            : true;
    }

    protected function notifyFailure(string $message): void
    {
        Notification::make()
            ->danger()
            ->title('Kenaikan kelas tidak diproses.')
            ->body($message)
            ->persistent()
            ->send();
    }
}

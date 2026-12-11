<?php

namespace App\Filament\Resources\Grades;

use App\Filament\Resources\Grades\Pages\ManageGradePivot;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Subject;
use App\Services\GradeService;
use App\Support\ReferenceDataCache;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class GradeResource extends Resource
{
    protected static ?string $model = Grade::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getModelLabel(): string
    {
        return 'Nilai';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Nilai';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akademik')
                    ->description('Pilih peserta didik dan mata pelajaran yang akan dinilai.')
                    ->icon('heroicon-o-academic-cap')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('academic_year_id')
                                ->label('Tahun Ajaran')
                                ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                                ->live()
                                ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                                ->afterStateUpdated(function (Set $set, $state): void {
                                    $set('learner_id', null);
                                    $activeSemester = filled($state)
                                        ? ReferenceDataCache::activeSemesterForYear((int) $state)
                                        : null;
                                    $set('semester_id', $activeSemester['id'] ?? null);
                                })
                                ->required(),
                            Select::make('semester_id')
                                ->label('Semester')
                                ->options(fn (Get $get): array => ReferenceDataCache::semesterOptions(
                                    filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null,
                                ))
                                ->default(function (): ?int {
                                    $activeYear = ReferenceDataCache::activeAcademicYear();

                                    return $activeYear
                                        ? (ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])['id'] ?? null)
                                        : null;
                                })
                                ->required(),
                            Select::make('class_id')
                                ->label('Kelas')
                                ->options(fn (): array => static::getFormClassOptions())
                                ->default(fn (): ?int => static::getDefaultFormClassId())
                                ->dehydrated(false)
                                ->required()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->columnSpanFull()
                                ->afterStateUpdated(function (Set $set): void {
                                    $set('learner_id', null);
                                    $set('subject_id', null);
                                })
                                ->afterStateHydrated(function (Set $set, $record): void {
                                    if ($record === null) {
                                        return;
                                    }

                                    $classId = null;

                                    if (filled($record->learner_id) && filled($record->academic_year_id)) {
                                        $classId = ClassLearner::where('learner_id', $record->learner_id)
                                            ->where('academic_year_id', $record->academic_year_id)
                                            ->value('class_id');
                                    }

                                    $classId ??= $record->subject?->class_id;

                                    if ($classId !== null) {
                                        $set('class_id', $classId);
                                    }
                                }),
                            Select::make('learner_id')
                                ->label('Peserta Didik')
                                ->options(fn (Get $get): array => static::getFormLearnerOptions($get('class_id'), $get('academic_year_id')))
                                ->placeholder(fn (Get $get): string => blank($get('class_id')) ? 'Pilih kelas terlebih dahulu' : 'Pilih peserta didik')
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('subject_id', null))
                                ->searchable()
                                ->required(),
                            Select::make('subject_id')
                                ->label('Mata Pelajaran')
                                ->options(fn (Get $get): array => static::getFormSubjectOptions($get('class_id')))
                                ->placeholder(fn (Get $get): string => blank($get('class_id')) ? 'Pilih kelas terlebih dahulu' : 'Pilih mata pelajaran')
                                ->searchable()
                                ->required(),
                        ]),
                    ]),

                Section::make('Rincian Komponen Nilai')
                    ->description('Masukkan nilai untuk setiap komponen. Nilai akhir akan dihitung otomatis.')
                    ->icon('heroicon-o-calculator')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('task_score')
                                ->label('Nilai Tugas')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('pts_score')
                                ->label('Nilai PTS')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('pas_score')
                                ->label('Nilai PAS')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('practice_score')
                                ->label('Nilai Praktik')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('final_score')
                                ->label('Nilai Akhir')
                                ->numeric()
                                ->disabled()
                                ->dehydrated()
                                ->extraInputAttributes(['class' => 'font-bold text-primary-600']),
                            Select::make('predicate')
                                ->label('Predikat')
                                ->options([
                                    'A' => 'A (Sangat Baik)',
                                    'B' => 'B (Baik)',
                                    'C' => 'C (Cukup)',
                                    'D' => 'D (Kurang)',
                                ])
                                ->disabled()
                                ->dehydrated()
                                ->nullable(),
                        ]),
                    ]),

                Section::make('Keterangan & Status')
                    ->icon('heroicon-o-document-text')
                    ->collapsed()
                    ->schema([
                        Textarea::make('description')
                            ->label('Catatan Khusus (Opsional)')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('competency_description')
                            ->label('Capaian Kompetensi')
                            ->default(null)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label('Status Penilaian')
                            ->options([
                                'draft' => 'Konsep (Draft)',
                                'published' => 'Diterbitkan (Final)',
                                'locked' => 'Terkunci (Tidak dapat diedit)',
                            ])
                            ->required()
                            ->default('draft')
                            ->selectablePlaceholder(false),
                    ]),
            ]);
    }

    /** @return array<int|string, string> */
    protected static function getFormClassOptions(): array
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return ReferenceDataCache::classOptions();
        }

        $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        return ReferenceDataCache::classOptions(classIds: $classIds->all());
    }

    protected static function getDefaultFormClassId(): ?int
    {
        $user = Filament::auth()->user();

        if (! $user || $user->hasRole('admin')) {
            return null;
        }

        $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        return $classIds->count() === 1 ? (int) $classIds->first() : null;
    }

    protected static function isFormClassAccessible(mixed $classId): bool
    {
        $user = Filament::auth()->user();

        if (! $user || blank($classId)) {
            return false;
        }

        return $user->hasRole('admin')
            || HomeroomTeacher::where('user_id', $user->id)
                ->where('class_id', $classId)
                ->exists();
    }

    /** @return array<int|string, string> */
    protected static function getFormLearnerOptions(mixed $classId, mixed $academicYearId): array
    {
        if (! static::isFormClassAccessible($classId) || blank($academicYearId)) {
            return [];
        }

        $learnerIds = ClassLearner::where('class_id', $classId)
            ->where('academic_year_id', $academicYearId)
            ->pluck('learner_id');

        return Learner::whereIn('id', $learnerIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    /** @return array<int|string, string> */
    protected static function getFormSubjectOptions(mixed $classId): array
    {
        if (! static::isFormClassAccessible($classId)) {
            return [];
        }

        return Subject::where('class_id', $classId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(function (Builder $query) {
                $user = Filament::auth()->user();
                $query->with([
                    'learner:id,name',
                    'subject:id,name',
                    'academicYear:id,name',
                    'semester:id,name',
                ]);

                if (! $user->hasRole('admin')) {
                    $query->whereExists(function ($subQuery) use ($user) {
                        $subQuery->selectRaw('1')
                            ->from('class_learners as cl_filter')
                            ->whereColumn('cl_filter.learner_id', 'grades.learner_id')
                            ->whereColumn('cl_filter.academic_year_id', 'grades.academic_year_id')
                            ->whereIn(
                                'cl_filter.class_id',
                                HomeroomTeacher::query()->select('class_id')->where('user_id', $user->id),
                            );
                    });

                }
            })
            ->columns([
                TextColumn::make('learner.name')
                    ->label('Peserta Didik')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Akademik')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('semester.name')
                    ->label('Semester')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('task_score')
                    ->label('Tugas')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('pts_score')
                    ->label('PTS')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('pas_score')
                    ->label('PAS')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('practice_score')
                    ->label('Praktik')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('final_score')
                    ->label('Nilai Akhir')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums'])
                    ->weight('bold'),
                TextColumn::make('predicate')
                    ->label('Predikat')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'A' => 'success',
                        'B' => 'info',
                        'C' => 'warning',
                        'D' => 'danger',
                        default => 'gray',
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'published' => 'success',
                        'locked' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Konsep',
                        'published' => 'Diterbitkan',
                        'locked' => 'Terkunci',
                        default => $state,
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(function (): array {
                        $user = Filament::auth()->user();
                        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

                        if ($homeroomClassIds->isNotEmpty()) {
                            return ReferenceDataCache::classOptions(classIds: $homeroomClassIds->all());
                        }

                        if ($user->hasRole('admin')) {
                            return ReferenceDataCache::classOptions();
                        }

                        return [];
                    })
                    ->placeholder('Semua Kelas')
                    ->multiple()
                    ->query(function (Builder $query, array $data): Builder {
                        $classIds = $data['values'] ?? [];

                        if (empty($classIds)) {
                            return $query;
                        }

                        return $query->whereExists(function ($subQuery) use ($classIds) {
                            $subQuery->selectRaw('1')
                                ->from('class_learners as cl_filter')
                                ->whereColumn('cl_filter.learner_id', 'grades.learner_id')
                                ->whereColumn('cl_filter.academic_year_id', 'grades.academic_year_id')
                                ->whereIn('cl_filter.class_id', $classIds);
                        });
                    }),
                SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name')
                    ->placeholder('Semua Mata Pelajaran')
                    ->multiple(),
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                    ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                    ->placeholder('Semua Tahun Ajaran'),
                SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->placeholder('Semua Semester')
                    ->options(function ($livewire): array {
                        $filters = $livewire->tableFilters;
                        $academicYearId = $filters['academic_year_id']['value'] ?? null;

                        return ReferenceDataCache::semesterOptions(
                            filled($academicYearId) ? (int) $academicYearId : null,
                        );
                    }),
            ])
            ->recordActions([
                EditAction::make()->color('gray')->outlined()->iconButton()->icon('heroicon-o-pencil-square'),
                DeleteAction::make()->color('danger')->outlined()->iconButton()->icon('heroicon-o-trash')
                    ->visible(fn () => auth()->check()),
            ])
            ->emptyStateHeading('Belum ada nilai')
            ->emptyStateDescription('Belum ada nilai untuk pilihan saat ini. Gunakan tombol Buat Nilai atau Impor Nilai di atas untuk menambahkan data.')
            ->emptyStateIcon('heroicon-o-document-text')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->color('danger')->icon('heroicon-o-trash')
                        ->visible(fn () => auth()->check()),
                ]),
            ]);
    }

    /** @return array<int|string, string> */
    public static function getLearnerOptions(mixed $livewire = null): array
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');
        $classIds = static::getSelectedClassIds($livewire);

        if ($classIds === null && $homeroomClassIds->isNotEmpty()) {
            $classIds = $homeroomClassIds;
        }

        if ($classIds === null && ! $user->hasRole('admin')) {
            return [];
        }

        if ($classIds !== null) {
            if ($homeroomClassIds->isNotEmpty()) {
                $classIds = $classIds->intersect($homeroomClassIds);
            }

            if ($classIds->isEmpty()) {
                return [];
            }
        }

        $query = Learner::query();

        if ($classIds !== null) {
            $query->whereIn('id', ClassLearner::whereIn('class_id', $classIds)->pluck('learner_id'));
        }

        return $query->orderBy('name')->pluck('name', 'id')->toArray();
    }

    /**
     * @param  mixed  $learnerId
     * @param  mixed  $livewire
     * @param  mixed  $currentSubjectId
     * @return array<int|string, string>
     */
    public static function getSubjectOptions($learnerId = null, $livewire = null, $currentSubjectId = null): array
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');
        $selectedClassIds = static::getSelectedClassIds($livewire);
        $classIds = null;

        if (filled($learnerId)) {
            $classIds = ClassLearner::where('learner_id', $learnerId)->pluck('class_id');
        } elseif ($selectedClassIds !== null) {
            $classIds = $selectedClassIds;
        } elseif ($homeroomClassIds->isNotEmpty()) {
            $classIds = $homeroomClassIds;
        }

        if ($classIds !== null && $homeroomClassIds->isNotEmpty()) {
            $classIds = $classIds->intersect($homeroomClassIds);
        }

        if ($classIds !== null && $classIds->isEmpty()) {
            return static::getSubjectOptionsByIds(filled($currentSubjectId) ? [$currentSubjectId] : []);
        }

        $options = Subject::query()
            ->whereNotNull('class_id')
            ->when($classIds !== null, fn (Builder $query) => $query->whereIn('class_id', $classIds))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();

        if (filled($currentSubjectId) && ! array_key_exists($currentSubjectId, $options)) {
            $options += static::getSubjectOptionsByIds([$currentSubjectId]);
        }

        return $options;
    }

    /** @return Collection<int, int>|null */
    protected static function getSelectedClassIds(mixed $livewire = null): ?Collection
    {
        if (! is_object($livewire) || ! property_exists($livewire, 'class_id')) {
            return null;
        }

        $classId = $livewire->class_id;

        return filled($classId) ? collect([(int) $classId]) : null;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int|string, string>
     */
    protected static function getSubjectOptionsByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return Subject::whereIn('id', $ids)->whereNotNull('class_id')->orderBy('name')->pluck('name', 'id')->toArray();
    }

    public static function updateFinalScore(Get $get, Set $set): void
    {
        $task = (float) ($get('task_score') ?? 0);
        $pts = (float) ($get('pts_score') ?? 0);
        $pas = (float) ($get('pas_score') ?? 0);
        $practice = (float) ($get('practice_score') ?? 0);

        $service = app(GradeService::class);
        $finalScore = $service->calculateFinalScore($task, $pts, $pas, $practice);
        $predicate = $service->determinePredicate($finalScore);

        $set('final_score', $finalScore);
        $set('predicate', $predicate);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGrades::route('/'),
            'rekap' => ManageGradePivot::route('/rekap'),
        ];
    }
}

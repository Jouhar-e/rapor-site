<?php

namespace App\Filament\Resources\Grades;

use App\Filament\Resources\Grades\Pages\ManageGradePivot;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\GradeService;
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
                            Select::make('learner_id')
                                ->label('Peserta Didik')
                                ->options(fn ($livewire = null): array => static::getLearnerOptions($livewire))
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('subject_id', null))
                                ->searchable()
                                ->required(),
                            Select::make('subject_id')
                                ->label('Mata Pelajaran')
                                ->options(fn (Get $get, $livewire = null): array => static::getSubjectOptions($get('learner_id'), $livewire, $get('subject_id')))
                                ->searchable()
                                ->required(),
                            Select::make('academic_year_id')
                                ->label('Tahun Ajaran')
                                ->relationship('academicYear', 'name', fn ($query) => $query->where('is_archived', false))
                                ->required(),
                            Select::make('semester_id')
                                ->label('Semester')
                                ->relationship('semester', 'name', fn ($query) => $query->whereHas('academicYear', fn ($q) => $q->where('is_archived', false)))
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
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('pts_score')
                                ->label('Nilai PTS')
                                ->numeric()
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('pas_score')
                                ->label('Nilai PAS')
                                ->numeric()
                                ->default(null)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => static::updateFinalScore($get, $set)),
                            TextInput::make('practice_score')
                                ->label('Nilai Praktik')
                                ->numeric()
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

    public static function table(Table $table): Table
    {
        return $table
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(function (Builder $query) {
                $user = Filament::auth()->user();
                $classIds = HomeroomTeacher::where('user_id', $user->id)
                    ->pluck('class_id');

                if ($classIds->isNotEmpty()) {
                    $learnerIds = ClassLearner::whereIn('class_id', $classIds)
                        ->pluck('learner_id');

                    $query->whereIn('learner_id', $learnerIds);

                    return;
                }

                if (! $user->hasRole('admin')) {
                    $query->whereRaw('0 = 1');
                }
            })
            ->columns([
                TextColumn::make('learner.name')
                    ->label('Peserta Didik')
                    ->searchable(),
                TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Akademik')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('semester.name')
                    ->label('Semester')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('task_score')
                    ->label('Tugas')
                    ->numeric()
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('pts_score')
                    ->label('PTS')
                    ->numeric()
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('pas_score')
                    ->label('PAS')
                    ->numeric()
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('practice_score')
                    ->label('Praktik')
                    ->numeric()
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('final_score')
                    ->label('Nilai Akhir')
                    ->numeric()
                    ->sortable()
                    ->weight('bold')
                    ->extraAttributes(['class' => 'rapor-metric']),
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
                    ->searchable(),
                TextColumn::make('completion_status')
                    ->label('Status Kelengkapan')
                    ->badge()
                    ->state(fn (Grade $record): string => in_array($record->status, ['published', 'locked'], true)
                        ? 'Tuntas'
                        : 'Belum Tuntas')
                    ->color(fn (string $state): string => $state === 'Tuntas' ? 'primary' : 'gray')
                    ->extraAttributes(fn (string $state): array => [
                        'class' => $state === 'Tuntas'
                            ? 'rapor-status-badge rapor-status--tuntas'
                            : 'rapor-status-badge rapor-status--belum',
                    ]),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->extraAttributes(['class' => 'rapor-metric']),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(function (): array {
                        $user = Filament::auth()->user();
                        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

                        if ($homeroomClassIds->isNotEmpty()) {
                            return Classes::whereIn('id', $homeroomClassIds)->pluck('name', 'id')->toArray();
                        }

                        if ($user->hasRole('admin')) {
                            return Classes::pluck('name', 'id')->toArray();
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

                        $learnerIds = ClassLearner::whereIn('class_id', $classIds)->pluck('learner_id');

                        return $query->whereIn('learner_id', $learnerIds);
                    }),
                SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name')
                    ->placeholder('Semua Mata Pelajaran')
                    ->multiple(),
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name', fn ($query) => $query->where('is_archived', false)->where('is_active', true))
                    ->placeholder('Semua Tahun Ajaran'),
                SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->placeholder('Semua Semester')
                    ->options(function ($livewire): array {
                        $filters = $livewire->tableFilters;
                        $academicYearId = $filters['academic_year_id']['value'] ?? null;

                        $query = Semester::whereHas('academicYear', fn ($q) => $q->where('is_archived', false));

                        if ($academicYearId) {
                            $query->where('academic_year_id', $academicYearId);
                        }

                        return $query->pluck('name', 'id')->toArray();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn () => auth()->check()),
            ])
            ->emptyStateHeading('Belum ada nilai')
            ->emptyStateDescription('Belum ada data nilai yang tercatat.')
            ->emptyStateIcon('heroicon-o-document-text')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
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

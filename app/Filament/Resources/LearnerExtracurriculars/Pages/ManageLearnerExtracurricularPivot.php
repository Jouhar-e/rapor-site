<?php

namespace App\Filament\Resources\LearnerExtracurriculars\Pages;

use App\Filament\Concerns\ResolvesHomeroomClasses;
use App\Filament\Resources\LearnerExtracurriculars\LearnerExtracurricularResource;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\HomeroomTeacher;
use App\Models\LearnerExtracurricular;
use App\Models\Semester;
use App\Services\ExcelService;
use App\Support\ReferenceDataCache;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageLearnerExtracurricularPivot extends Page implements HasTable
{
    use InteractsWithTable;
    use ResolvesHomeroomClasses;

    protected static string $resource = LearnerExtracurricularResource::class;

    protected string $view = 'filament.resources.learner-extracurriculars.pages.manage-learner-extracurricular-pivot';

    protected static ?string $title = 'Rekap Nilai Ekstrakurikuler';

    public ?int $class_id = null;

    public ?int $academic_year_id = null;

    public ?int $semester_id = null;

    public ?int $extracurricular_id = null;

    public function getBreadcrumbs(): array
    {
        return [
            LearnerExtracurricularResource::getUrl('manage') => 'Nilai Ekstrakurikuler',
            'Rekap Ekstrakurikuler',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manage')->color('primary')
                ->label('Input Nilai Ekstrakurikuler')
                ->icon('heroicon-o-pencil-square')
                ->url(LearnerExtracurricularResource::getUrl('manage')),
            Action::make('export')->color('success')->outlined()
                ->label('Ekspor Nilai Ekstrakurikuler')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('exportExtracurricularPivot'),
        ];
    }

    public function exportExtracurricularPivot(): StreamedResponse
    {
        $user = Filament::auth()->user();
        $classIds = $this->resolveAccessibleClassIds($this->class_id);

        if (empty($classIds) && ! $user?->hasRole('admin')) {
            abort(403);
        }

        $extraIds = Extracurricular::orderBy('name')->pluck('id');
        $extraCasts = $extraIds->map(fn ($id) => "MAX(CASE WHEN le.extracurricular_id = {$id} THEN le.predicate END) as extra_{$id}")->implode(', ');

        $selectColumns = [
            'l.name as learner_name',
            'ay.name as academic_year',
            's.name as semester',
        ];

        if ($extraCasts !== '') {
            $selectColumns[] = DB::raw($extraCasts);
        }

        $records = DB::table('learner_extracurriculars', 'le')
            ->select($selectColumns)
            ->join('learners as l', 'l.id', '=', 'le.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'le.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'le.semester_id')
            ->where('ay.is_archived', false)
            ->when($this->academic_year_id, fn ($q, $v) => $q->where('le.academic_year_id', $v))
            ->when($this->semester_id, fn ($q, $v) => $q->where('le.semester_id', $v))
            ->when($this->extracurricular_id, fn ($q, $v) => $q->where('le.extracurricular_id', $v))
            ->when(! empty($classIds), function ($q) use ($classIds) {
                $q->whereExists(function ($subQuery) use ($classIds) {
                    $subQuery->selectRaw('1')
                        ->from('class_learners as cl_filter')
                        ->whereColumn('cl_filter.learner_id', 'le.learner_id')
                        ->whereColumn('cl_filter.academic_year_id', 'le.academic_year_id')
                        ->whereIn('cl_filter.class_id', $classIds);
                });
            })
            ->groupBy('l.id', 'l.name', 'ay.id', 'ay.name', 's.id', 's.name')
            ->orderBy('l.name')
            ->get();

        $academicYearName = $this->academic_year_id ? AcademicYear::find($this->academic_year_id)?->name : 'all';
        $semesterName = $this->semester_id ? Semester::find($this->semester_id)?->name : 'all';

        $extracurriculars = Extracurricular::orderBy('name')->pluck('name', 'id');

        $excel = app(ExcelService::class);

        return $excel->exportExtracurricularPivot($records, $academicYearName, $semesterName, $extracurriculars);
    }

    public function mount(): void
    {
        $activeYear = ReferenceDataCache::activeAcademicYear();
        $this->academic_year_id = $activeYear['id'] ?? null;
        $activeSemester = $activeYear ? ReferenceDataCache::activeSemesterForYear($activeYear['id']) : null;
        $this->semester_id = $activeSemester['id'] ?? null;

        $user = Filament::auth()->user();
        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        if ($homeroomClassIds->isNotEmpty()) {
            if ($homeroomClassIds->count() === 1) {
                $this->class_id = $homeroomClassIds->first();
            } else {
                $this->class_id = null;
            }
        } elseif ($user->hasRole('admin')) {
            $this->class_id = null;
        }
    }

    public function filterForm(Schema $schema): Schema
    {
        $user = Filament::auth()->user();
        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        $components = [];

        if ($user->hasRole('admin') || $homeroomClassIds->isEmpty() || $homeroomClassIds->count() > 1) {
            $classOptions = $user->hasRole('admin')
                ? ReferenceDataCache::classOptions()
                : ReferenceDataCache::classOptions(classIds: $homeroomClassIds->all());

            $components[] = Select::make('class_id')
                ->label('Kelas')
                ->options($classOptions)
                ->placeholder('Semua Kelas')
                ->live()
                ->afterStateUpdated(fn () => $this->updatedClassId());
        }

        $components[] = Select::make('academic_year_id')
            ->label('Tahun Ajaran')
            ->options(fn (): array => ReferenceDataCache::academicYearOptions())
            ->placeholder('Semua Tahun Ajaran')
            ->live()
            ->afterStateUpdated(fn () => $this->updatedAcademicYearId());

        $components[] = Select::make('semester_id')
            ->label('Semester')
            ->options(fn (): array => ReferenceDataCache::semesterOptions($this->academic_year_id))
            ->placeholder('Semua Semester')
            ->live()
            ->afterStateUpdated(fn () => $this->updatedSemesterId());

        $components[] = Select::make('extracurricular_id')
            ->label('Ekstrakurikuler')
            ->options(fn () => Extracurricular::orderBy('name')->pluck('name', 'id'))
            ->placeholder('Semua Ekstrakurikuler')
            ->live()
            ->afterStateUpdated(fn () => $this->updatedExtracurricularId());

        return $schema
            ->columns(['default' => 1, 'md' => 4])
            ->components($components);
    }

    public function table(Table $table): Table
    {
        $extracurriculars = Extracurricular::orderBy('name')->get();

        $columns = [
            TextColumn::make('learner_name')
                ->label('Peserta Didik')
                ->searchable()
                ->sortable()
                ->extraHeaderAttributes(['class' => 'fi-sticky-learner'])
                ->extraCellAttributes(['class' => 'fi-sticky-learner']),
            TextColumn::make('academic_year')
                ->label('Tahun Ajaran')
                ->sortable(),
            TextColumn::make('semester')
                ->label('Semester')
                ->sortable(),
        ];

        foreach ($extracurriculars as $extracurricular) {
            $extraId = $extracurricular->id;

            $columns[] = TextColumn::make("extra_{$extraId}")
                ->label($extracurricular->name)
                ->alignCenter()
                ->sortable()
                ->state(function (mixed $record) use ($extraId): string {
                    return $record?->{"extra_{$extraId}"} ?? '-';
                })
                ->color(fn (string $state): ?string => $state === '-' || $state === '' ? null : 'success');
        }

        return $table
            ->query($this->getTableQuery())
            ->columns($columns)
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->defaultKeySort(false)
            ->defaultSort('learner_name');
    }

    protected function getTableQuery(): Builder
    {
        $user = Filament::auth()->user();
        $classIds = $this->resolveAccessibleClassIds($this->class_id);

        if (empty($classIds) && ! $user?->hasRole('admin')) {
            return LearnerExtracurricular::query()->whereRaw('0 = 1');
        }

        $extraIds = Extracurricular::orderBy('name')->pluck('id');
        $extraCasts = $extraIds->map(fn ($id) => "MAX(CASE WHEN le.extracurricular_id = {$id} THEN le.predicate END) as extra_{$id}")->implode(', ');

        $selectColumns = [
            'l.name as learner_name',
            'ay.name as academic_year',
            's.name as semester',
        ];

        if ($extraCasts !== '') {
            $selectColumns[] = DB::raw($extraCasts);
        }

        $sub = DB::table('learner_extracurriculars', 'le')
            ->select($selectColumns)
            ->join('learners as l', 'l.id', '=', 'le.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'le.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'le.semester_id')
            ->when($this->academic_year_id, fn ($q, $v) => $q->where('le.academic_year_id', $v))
            ->when($this->semester_id, fn ($q, $v) => $q->where('le.semester_id', $v))
            ->when($this->extracurricular_id, fn ($q, $v) => $q->where('le.extracurricular_id', $v))
            ->when(! empty($classIds), function ($q) use ($classIds) {
                $q->whereExists(function ($subQuery) use ($classIds) {
                    $subQuery->selectRaw('1')
                        ->from('class_learners as cl_filter')
                        ->whereColumn('cl_filter.learner_id', 'le.learner_id')
                        ->whereColumn('cl_filter.academic_year_id', 'le.academic_year_id')
                        ->whereIn('cl_filter.class_id', $classIds);
                });
            })
            ->groupBy('l.id', 'l.name', 'ay.id', 'ay.name', 's.id', 's.name');

        return LearnerExtracurricular::query()
            ->fromSub($sub, 'extra_pivot')
            ->select('*');
    }

    public function getTableRecordKey(Model|array $record): string
    {
        if ($record instanceof Model) {
            return $record->getKey() ?? spl_object_id($record);
        }

        return parent::getTableRecordKey($record);
    }

    public function updatedAcademicYearId(): void
    {
        $activeSemester = filled($this->academic_year_id)
            ? ReferenceDataCache::activeSemesterForYear((int) $this->academic_year_id)
            : null;
        $this->semester_id = $activeSemester['id'] ?? null;
        $this->resetTable();
    }

    public function updatedSemesterId(): void
    {
        $this->resetTable();
    }

    public function updatedClassId(): void
    {
        $this->academic_year_id = null;
        $this->semester_id = null;
        $this->resetTable();
    }

    public function updatedExtracurricularId(): void
    {
        $this->resetTable();
    }
}

<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Extracurricular;
use App\Models\Learner;
use App\Models\Semester;
use App\Services\ExcelService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReportExtracurriculars extends Page implements HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $title = 'Laporan Ekstrakurikuler';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 5;

    protected ?string $heading = 'Laporan Ekstrakurikuler';

    protected string $view = 'filament.pages.report-extracurriculars';

    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.dashboard') => 'Beranda',
            'Laporan',
            'Laporan Ekstrakurikuler',
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can('report.view');
    }

    public ?array $filters = [];

    public function mount(): void
    {
        $activeYear = ReferenceDataCache::activeAcademicYear();
        $activeSemester = $activeYear
            ? ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])
            : null;

        $this->filterForm->fill([
            'academic_year_id' => $activeYear['id'] ?? null,
            'semester_id' => $activeSemester['id'] ?? null,
        ]);
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('class_id')
                    ->label('Kelas')
                    ->options(fn (): array => ReferenceDataCache::classOptions(includeArchived: true))
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua Kelas')
                    ->live()
                    ->afterStateUpdated(function (callable $set) {
                        $set('academic_year_id', null);
                        $set('semester_id', null);
                        $this->resetTable();
                    }),
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions(activeOnly: false))
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua Tahun Ajaran')
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set): void {
                        $activeSemester = filled($state)
                            ? ReferenceDataCache::activeSemesterForYear((int) $state)
                            : null;
                        $set('semester_id', $activeSemester['id'] ?? null);
                        $this->resetTable();
                    }),
                Select::make('semester_id')
                    ->label('Semester')
                    ->options(fn (callable $get) => $get('academic_year_id')
                        ? ReferenceDataCache::semesterOptions((int) $get('academic_year_id'), activeOnly: false)
                        : ReferenceDataCache::semesterOptions(activeOnly: false)
                    )
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua Semester')
                    ->live()
                    ->afterStateUpdated(fn () => $this->resetTable()),
            ])
            ->columns(['default' => 1, 'md' => 3])
            ->statePath('filters');
    }

    public function updated($propertyName): void
    {
        if (str_starts_with($propertyName, 'filters.')) {
            $this->resetTable();
        }
    }

    public function table(Table $table): Table
    {
        $extracurriculars = Extracurricular::orderBy('name')->get();

        $columns = [
            TextColumn::make('learner_name')
                ->label('Peserta Didik')
                ->searchable()
                ->sortable(),
            TextColumn::make('class_name')
                ->label('Kelas')
                ->sortable(),
            TextColumn::make('academic_year')
                ->label('Tahun Ajaran')
                ->sortable(),
            TextColumn::make('semester')
                ->label('Semester')
                ->sortable(),
        ];

        foreach ($extracurriculars as $extracurricular) {
            $id = $extracurricular->id;

            $columns[] = TextColumn::make("extracurricular_{$id}")
                ->label($extracurricular->name)
                ->alignCenter()
                ->sortable()
                ->state(function (mixed $record) use ($id): string {
                    return $record?->{"extracurricular_{$id}"} ?? '-';
                });
        }

        return $table
            ->query($this->getTableQuery())
            ->columns($columns)
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->defaultKeySort(false)
            ->defaultSort('learner_name')
            ->headerActions([
                Action::make('exportExcel')->color('success')->outlined()
                    ->label('Ekspor Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => $this->exportExcel()),
            ])
            ->emptyStateHeading('Tidak ada data laporan')
            ->emptyStateDescription('Periksa kembali pilihan kelas, tahun ajaran, atau semester.')
            ->emptyStateIcon('heroicon-o-document-magnifying-glass');
    }

    protected function getTableQuery(): Builder
    {
        $classId = $this->filters['class_id'] ?? null;
        $classIds = $classId ? [$classId] : Classes::pluck('id')->toArray();

        $extracurricularIds = Extracurricular::orderBy('name')->pluck('id');
        $subjectCasts = $extracurricularIds->map(fn ($id) => "MAX(CASE WHEN le.extracurricular_id = {$id} THEN le.predicate END) as extracurricular_{$id}")->implode(', ');

        $selectColumns = [
            'l.nis as nis',
            'l.name as learner_name',
            'c.name as class_name',
            'ay.name as academic_year',
            's.name as semester',
        ];

        if ($subjectCasts !== '') {
            $selectColumns[] = DB::raw($subjectCasts);
        }

        $sub = DB::table('learner_extracurriculars', 'le')
            ->select($selectColumns)
            ->join('learners as l', 'l.id', '=', 'le.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'le.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'le.semester_id')
            ->leftJoin('class_learners as cl', function ($join) {
                $join->on('cl.learner_id', '=', 'le.learner_id')
                    ->whereColumn('cl.academic_year_id', '=', 'le.academic_year_id');
            })
            ->leftJoin('classes as c', 'c.id', '=', 'cl.class_id')
            ->when($this->filters['academic_year_id'] ?? null, fn ($q, $v) => $q->where('le.academic_year_id', $v))
            ->when($this->filters['semester_id'] ?? null, fn ($q, $v) => $q->where('le.semester_id', $v))
            ->when(! empty($classIds), function ($q) use ($classIds) {
                $q->whereExists(function ($subQuery) use ($classIds) {
                    $subQuery->selectRaw('1')
                        ->from('class_learners as cl_filter')
                        ->whereColumn('cl_filter.learner_id', 'le.learner_id')
                        ->whereColumn('cl_filter.academic_year_id', 'le.academic_year_id')
                        ->whereIn('cl_filter.class_id', $classIds);
                });
            })
            ->groupBy('l.id', 'l.nis', 'l.name', 'c.id', 'c.name', 'ay.id', 'ay.name', 's.id', 's.name');

        return Learner::query()
            ->fromSub($sub, 'extracurricular_pivot')
            ->select('*');
    }

    public function getTableRecordKey(Model|array $record): string
    {
        if ($record instanceof Model) {
            return $record->getKey() ?? spl_object_id($record);
        }

        return parent::getTableRecordKey($record);
    }

    public function exportExcel(): StreamedResponse
    {
        $classId = $this->filters['class_id'] ?? null;
        $classIds = $classId ? [$classId] : Classes::pluck('id')->toArray();
        $extracurricularIds = Extracurricular::orderBy('name')->pluck('id');
        $subjectCasts = $extracurricularIds->map(fn ($id) => "MAX(CASE WHEN le.extracurricular_id = {$id} THEN le.predicate END) as extracurricular_{$id}")->implode(', ');

        $selectColumns = [
            'l.nis as nis',
            'l.name as learner_name',
            'c.name as class_name',
            'ay.name as academic_year',
            's.name as semester',
        ];

        if ($subjectCasts !== '') {
            $selectColumns[] = DB::raw($subjectCasts);
        }

        $records = DB::table('learner_extracurriculars', 'le')
            ->select($selectColumns)
            ->join('learners as l', 'l.id', '=', 'le.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'le.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'le.semester_id')
            ->leftJoin('class_learners as cl', function ($join) {
                $join->on('cl.learner_id', '=', 'le.learner_id')
                    ->whereColumn('cl.academic_year_id', '=', 'le.academic_year_id');
            })
            ->leftJoin('classes as c', 'c.id', '=', 'cl.class_id')
            ->when($this->filters['academic_year_id'] ?? null, fn ($q, $v) => $q->where('le.academic_year_id', $v))
            ->when($this->filters['semester_id'] ?? null, fn ($q, $v) => $q->where('le.semester_id', $v))
            ->when(! empty($classIds), function ($q) use ($classIds) {
                $q->whereExists(function ($subQuery) use ($classIds) {
                    $subQuery->selectRaw('1')
                        ->from('class_learners as cl_filter')
                        ->whereColumn('cl_filter.learner_id', 'le.learner_id')
                        ->whereColumn('cl_filter.academic_year_id', 'le.academic_year_id')
                        ->whereIn('cl_filter.class_id', $classIds);
                });
            })
            ->groupBy('l.id', 'l.nis', 'l.name', 'c.id', 'c.name', 'ay.id', 'ay.name', 's.id', 's.name')
            ->orderBy('l.name')
            ->get();

        $extracurriculars = Extracurricular::orderBy('name')->get();
        $academicYearName = $this->filters['academic_year_id'] ?? null
            ? AcademicYear::find($this->filters['academic_year_id'])?->name
            : 'all';
        $semesterName = $this->filters['semester_id'] ?? null
            ? Semester::find($this->filters['semester_id'])?->name
            : 'all';
        $className = $this->filters['class_id'] ?? null
            ? Classes::find($this->filters['class_id'])?->name
            : 'all';

        return app(ExcelService::class)->exportExtracurricularPivot(
            $records,
            $academicYearName,
            $semesterName,
            $extracurriculars,
        );
    }
}

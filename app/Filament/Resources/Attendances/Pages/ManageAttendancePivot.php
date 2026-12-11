<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Concerns\ResolvesHomeroomClasses;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\HomeroomTeacher;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageAttendancePivot extends Page implements HasTable
{
    use InteractsWithTable;
    use ResolvesHomeroomClasses;

    protected static string $resource = AttendanceResource::class;

    protected string $view = 'filament.resources.attendances.pages.manage-attendance-pivot';

    protected static ?string $title = 'Rekap Presensi';

    public ?int $class_id = null;

    public ?int $academic_year_id = null;

    public ?int $semester_id = null;

    public function getBreadcrumbs(): array
    {
        return [
            AttendanceResource::getUrl('manage') => 'Presensi',
            'Rekap Presensi',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manage')->color('primary')
                ->label('Input Presensi')
                ->icon('heroicon-o-pencil-square')
                ->url(AttendanceResource::getUrl('manage')),
            Action::make('export')->color('success')->outlined()
                ->label('Ekspor Presensi')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('exportPivot'),
        ];
    }

    public function exportPivot(): StreamedResponse
    {
        $user = Filament::auth()->user();
        $classIds = $this->resolveAccessibleClassIds($this->class_id);

        if (empty($classIds) && ! $user?->hasRole('admin')) {
            abort(403);
        }

        $records = Attendance::query()
            ->select([
                'l.name as learner_name',
                'l.nis as nis',
                'ay.name as academic_year',
                's.name as semester',
                'a.sick',
                'a.permission',
                'a.absent',
            ])
            ->from('attendances as a')
            ->join('learners as l', 'l.id', '=', 'a.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'a.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'a.semester_id')
            ->when($this->academic_year_id, fn ($q, $v) => $q->where('a.academic_year_id', $v))
            ->when($this->semester_id, fn ($q, $v) => $q->where('a.semester_id', $v))
            ->where('ay.is_archived', false)
            ->when(! empty($classIds), function ($q) use ($classIds) {
                $q->whereExists(function ($subQuery) use ($classIds) {
                    $subQuery->selectRaw('1')
                        ->from('class_learners as cl_filter')
                        ->whereColumn('cl_filter.learner_id', 'a.learner_id')
                        ->whereColumn('cl_filter.academic_year_id', 'a.academic_year_id')
                        ->whereIn('cl_filter.class_id', $classIds);
                });
            })
            ->orderBy('l.name')
            ->get();

        $academicYearName = $this->academic_year_id ? AcademicYear::find($this->academic_year_id)?->name : 'all';
        $semesterName = $this->semester_id ? Semester::find($this->semester_id)?->name : 'all';

        $excel = app(ExcelService::class);

        return $excel->exportAttendancePivot($records, $academicYearName, $semesterName);
    }

    public function mount(): void
    {
        $activeYear = ReferenceDataCache::activeAcademicYear();
        $this->academic_year_id = $activeYear['id'] ?? null;
        $activeSemester = $activeYear ? ReferenceDataCache::activeSemesterForYear($activeYear['id']) : null;
        $this->semester_id = $activeSemester['id'] ?? null;

        $user = Filament::auth()->user();
        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        if ($homeroomClassIds->count() === 1) {
            $this->class_id = $homeroomClassIds->first();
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

        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components($components);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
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
                TextColumn::make('sick')
                    ->label('Sakit')
                    ->numeric()
                    ->sortable()
                    ->extraCellAttributes(['class' => 'tabular-nums'])
                    ->alignCenter(),
                TextColumn::make('permission')
                    ->label('Izin')
                    ->numeric()
                    ->sortable()
                    ->extraCellAttributes(['class' => 'tabular-nums'])
                    ->alignCenter(),
                TextColumn::make('absent')
                    ->label('Tanpa Keterangan')
                    ->numeric()
                    ->sortable()
                    ->extraCellAttributes(['class' => 'tabular-nums'])
                    ->alignCenter(),
                TextColumn::make('total')
                    ->label('Total')
                    ->numeric()
                    ->sortable()
                    ->extraCellAttributes(['class' => 'tabular-nums'])
                    ->alignCenter()
                    ->state(function (mixed $record): string {
                        return (int) ($record?->sick ?? 0) + (int) ($record?->permission ?? 0) + (int) ($record?->absent ?? 0);
                    }),
            ])
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->defaultKeySort(false)
            ->defaultSort('learner_name');
    }

    protected function getTableQuery(): Builder
    {
        $user = Filament::auth()->user();
        $classIds = $this->resolveAccessibleClassIds($this->class_id);

        $query = Attendance::query()
            ->select([
                'l.name as learner_name',
                'ay.name as academic_year',
                's.name as semester',
                'a.sick',
                'a.permission',
                'a.absent',
            ])
            ->from('attendances as a')
            ->join('learners as l', 'l.id', '=', 'a.learner_id')
            ->join('academic_years as ay', 'ay.id', '=', 'a.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'a.semester_id')
            ->when($this->academic_year_id, fn ($q, $v) => $q->where('a.academic_year_id', $v))
            ->when($this->semester_id, fn ($q, $v) => $q->where('a.semester_id', $v));

        if (empty($classIds) && ! $user->hasRole('admin')) {
            return $query->whereRaw('0 = 1');
        }

        return $query->when(! empty($classIds), function ($q) use ($classIds) {
            $q->whereExists(function ($subQuery) use ($classIds) {
                $subQuery->selectRaw('1')
                    ->from('class_learners as cl_filter')
                    ->whereColumn('cl_filter.learner_id', 'a.learner_id')
                    ->whereColumn('cl_filter.academic_year_id', 'a.academic_year_id')
                    ->whereIn('cl_filter.class_id', $classIds);
            });
        });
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
        $this->resetTable();
    }
}

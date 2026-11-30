<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Resources\Attendances\AttendanceResource;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\Semester;
use App\Services\ExcelService;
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

    protected static string $resource = AttendanceResource::class;

    protected string $view = 'filament.resources.attendances.pages.manage-attendance-pivot';

    protected static ?string $title = 'Rekap Presensi';

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return ['rapor-registry-page'];
    }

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
            Action::make('manage')
                ->label('Input Presensi')
                ->icon('heroicon-o-pencil-square')
                ->url(AttendanceResource::getUrl('manage')),
            Action::make('export')
                ->label('Ekspor Presensi')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('exportPivot')
                ->color('success'),
        ];
    }

    public function exportPivot(): StreamedResponse
    {
        $user = Filament::auth()->user();

        $classIds = [];
        if ($this->class_id) {
            $classIds = [$this->class_id];
        } elseif ($user->hasRole('admin')) {
            $classIds = Classes::pluck('id')->toArray();
        } else {
            $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id')->toArray();
        }

        if (empty($classIds) && ! $user->hasRole('admin')) {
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
                $learnerIds = ClassLearner::whereIn('class_id', $classIds)->pluck('learner_id');
                $q->whereIn('a.learner_id', $learnerIds);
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
        $activeYear = AcademicYear::where('is_active', true)->where('is_archived', false)->first();
        $this->academic_year_id = $activeYear?->id;
        $activeSemester = $activeYear
            ? Semester::where('academic_year_id', $activeYear->id)->where('is_active', true)->first()
            : null;
        $this->semester_id = $activeSemester?->id;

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

        if ($homeroomClassIds->isEmpty() || $homeroomClassIds->count() > 1) {
            $classOptions = $homeroomClassIds->isNotEmpty()
                ? Classes::whereIn('id', $homeroomClassIds)->pluck('name', 'id')
                : Classes::pluck('name', 'id');

            $components[] = Select::make('class_id')
                ->label('Kelas')
                ->options($classOptions)
                ->placeholder('Semua Kelas')
                ->live()
                ->afterStateUpdated(fn () => $this->updatedClassId());
        }

        $components[] = Select::make('academic_year_id')
            ->label('Tahun Ajaran')
            ->options(fn () => AcademicYear::where('is_archived', false)->where('is_active', true)->pluck('name', 'id'))
            ->placeholder('Semua Tahun Ajaran')
            ->live()
            ->afterStateUpdated(fn () => $this->updatedAcademicYearId());

        $components[] = Select::make('semester_id')
            ->label('Semester')
            ->options(fn () => $this->academic_year_id
                ? Semester::where('academic_year_id', $this->academic_year_id)->whereHas('academicYear', fn ($q) => $q->where('is_archived', false))->pluck('name', 'id')
                : Semester::whereHas('academicYear', fn ($q) => $q->where('is_archived', false))->pluck('name', 'id')
            )
            ->placeholder('Semua Semester')
            ->live()
            ->afterStateUpdated(fn () => $this->updatedSemesterId());

        return $schema
            ->columns(['default' => 1, 'md' => 4])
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
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('semester')
                    ->label('Semester')
                    ->sortable()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('sick')
                    ->label('Sakit')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('permission')
                    ->label('Izin')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('absent')
                    ->label('Tanpa Keterangan')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('total')
                    ->label('Total')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->state(function (mixed $record): string {
                        return (int) ($record?->sick ?? 0) + (int) ($record?->permission ?? 0) + (int) ($record?->absent ?? 0);
                    })
                    ->extraAttributes(['class' => 'rapor-metric']),
                TextColumn::make('completion_status')
                    ->label('Status Kelengkapan')
                    ->alignCenter()
                    ->badge()
                    ->state(fn (mixed $record): string => (int) ($record?->absent ?? 0) === 0
                        ? 'Tuntas'
                        : 'Belum Tuntas')
                    ->color(fn (string $state): string => $state === 'Tuntas' ? 'primary' : 'gray')
                    ->extraAttributes(fn (string $state): array => [
                        'class' => $state === 'Tuntas'
                            ? 'rapor-status-badge rapor-status--tuntas'
                            : 'rapor-status-badge rapor-status--belum',
                    ]),
            ])
            ->paginated(false)
            ->defaultKeySort(false)
            ->defaultSort('learner_name');
    }

    protected function getTableQuery(): Builder
    {
        $user = Filament::auth()->user();

        $classIds = [];
        if ($this->class_id) {
            $classIds = [$this->class_id];
        } elseif ($user->hasRole('admin')) {
            $classIds = Classes::pluck('id')->toArray();
        } else {
            $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id')->toArray();
        }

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
            $learnerIds = ClassLearner::whereIn('class_id', $classIds)->pluck('learner_id');
            $q->whereIn('a.learner_id', $learnerIds);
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
        $this->semester_id = null;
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

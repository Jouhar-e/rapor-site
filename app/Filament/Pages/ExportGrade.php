<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Grades\GradeResource;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\ExcelService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportGrade extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Ekspor Nilai';

    protected ?string $heading = 'Ekspor Nilai';

    protected string $view = 'filament.pages.export-grade';

    public static function canAccess(): bool
    {
        return auth()->user()->can('export.grade');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                            ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $activeSemester = filled($state)
                                    ? ReferenceDataCache::activeSemesterForYear((int) $state)
                                    : null;
                                $set('semester_id', $activeSemester['id'] ?? null);
                            }),
                        Select::make('semester_id')
                            ->label('Semester')
                            ->options(fn (callable $get): array => ReferenceDataCache::semesterOptions(
                                filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null,
                            ))
                            ->default(function (): ?int {
                                $activeYear = ReferenceDataCache::activeAcademicYear();

                                return $activeYear
                                    ? (ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])['id'] ?? null)
                                    : null;
                            })
                            ->required()
                            ->live(),
                        Select::make('class_id')
                            ->label('Kelas')
                            ->options(function () {
                                $user = auth()->user();

                                if ($user?->hasRole('admin')) {
                                    return Classes::pluck('name', 'id');
                                }

                                $classIds = $user?->homeroomTeachers()->pluck('class_id') ?? collect();

                                return Classes::whereIn('id', $classIds)->pluck('name', 'id');
                            })
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('subject_id', null)),
                        Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->options(fn (callable $get) => $get('class_id')
                                ? Subject::where('class_id', $get('class_id'))->pluck('name', 'id')
                                : [])
                            ->required()
                            ->reactive(),
                    ]),
            ])
            ->statePath('data');
    }

    public function export(): StreamedResponse
    {
        $user = auth()->user();
        $rawClassId = $this->data['class_id'] ?? null;

        if ($rawClassId !== null && ! $user?->hasRole('admin')) {
            $allowedClassIds = $user?->homeroomTeachers()->pluck('class_id')->map(fn ($id): int => (int) $id)->all() ?? [];
            abort_unless(in_array((int) $rawClassId, $allowedClassIds, true), 403);
        }

        $state = $this->form->getState();

        if (! $user?->hasRole('admin')) {
            $allowedClassIds = $user?->homeroomTeachers()->pluck('class_id')->map(fn ($id): int => (int) $id)->all() ?? [];
            abort_unless(in_array((int) ($state['class_id'] ?? 0), $allowedClassIds, true), 403);
        }

        $subjectExistsInClass = Subject::where('id', $state['subject_id'])
            ->where('class_id', $state['class_id'])
            ->exists();
        abort_unless($subjectExistsInClass, 403);

        $grades = Grade::with(['learner', 'subject'])
            ->where('academic_year_id', $state['academic_year_id'])
            ->where('semester_id', $state['semester_id'])
            ->where('subject_id', $state['subject_id'])
            ->whereHas('learner', function ($q) use ($state) {
                $q->whereHas('classLearners', function ($q) use ($state) {
                    $q->where('class_id', $state['class_id'])
                        ->where('academic_year_id', $state['academic_year_id']);
                });
            })
            ->join('learners', 'grades.learner_id', '=', 'learners.id')
            ->orderBy('learners.name')
            ->select('grades.*')
            ->get();

        $subject = Subject::find($state['subject_id']);
        $academicYear = AcademicYear::find($state['academic_year_id']);
        $semester = Semester::find($state['semester_id']);
        $className = Classes::find($state['class_id'])?->name ?? '';

        $excel = app(ExcelService::class);

        return $excel->exportGrades(
            $grades,
            $subject?->name ?? '',
            $className,
            $academicYear?->name ?? '',
            $semester?->name ?? ''
        );
    }

    public function getBreadcrumbs(): array
    {
        return [
            GradeResource::getUrl('index') => 'Nilai',
            'Ekspor Nilai',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->color('success')->outlined()->icon('heroicon-o-arrow-down-tray')
                ->label('Unduh Excel')
                ->action('export'),
            Action::make('back')->outlined()
                ->label('Kembali ke Input Nilai')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => GradeResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}

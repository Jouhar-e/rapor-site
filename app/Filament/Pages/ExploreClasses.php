<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\Program;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use UnitEnum;

class ExploreClasses extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected string $view = 'filament.pages.explore-classes';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 99;

    protected static ?string $title = 'Jelajahi Kelas';

    public static function canAccess(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    public ?int $academic_year_id = null;

    public ?int $program_id = null;

    public ?int $class_id = null;

    public array $treeData = [];

    public array $treeYearIds = [];

    public array $treeClassIds = [];

    public array $expandedYearIds = [];

    public int $totalClasses = 0;

    public int $totalLearners = 0;

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Beranda',
            'Jelajahi Kelas',
        ];
    }

    public function mount(): void
    {
        $this->buildTree();
    }

    public function updated(string $propertyName): void
    {
        $this->buildTree();
    }

    protected function getFilterOptions(): array
    {
        $years = collect(ReferenceDataCache::academicYears(activeOnly: false));

        $classIds = ClassLearner::query()
            ->when($this->academic_year_id, fn ($q) => $q->where('academic_year_id', $this->academic_year_id))
            ->distinct('class_id')
            ->pluck('class_id');

        $classes = Classes::with('program:id,name')
            ->whereIn('id', $classIds)
            ->get();

        return [$years, $classes];
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->placeholder('Semua Tahun Ajaran')
                    ->live()
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions(activeOnly: false))
                    ->afterStateUpdated(fn () => null),

                Select::make('program_id')
                    ->label('Program')
                    ->placeholder('Semua Program')
                    ->live()
                    ->options(fn () => Program::where('is_active', true)->pluck('name', 'id'))
                    ->afterStateUpdated(fn () => null),

                Select::make('class_id')
                    ->label('Kelas')
                    ->placeholder('Semua Kelas')
                    ->live()
                    ->options(fn () => Classes::query()
                        ->when($this->program_id, fn ($q) => $q->where('program_id', $this->program_id))
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->afterStateUpdated(fn () => null),
            ]);
    }

    public function buildTree(): void
    {
        // === TAMBAHKAN DUA BARIS INI UNTUK MERESET ANGKA ===
        $this->totalClasses = 0;
        $this->totalLearners = 0;
        // ====================================================

        $years = collect(ReferenceDataCache::academicYears(activeOnly: false))
            ->when($this->academic_year_id, fn ($years) => $years->where('id', $this->academic_year_id)->values());

        $classLearners = ClassLearner::query()
            ->select(['id', 'academic_year_id', 'class_id', 'learner_id'])
            ->with('learner:id,name,nis,nisn')
            ->whereIn('academic_year_id', $years->pluck('id'))
            ->when($this->class_id, fn ($q) => $q->where('class_id', $this->class_id))
            ->get()
            ->groupBy(['academic_year_id', 'class_id']);

        $allClassIds = collect();
        foreach ($classLearners as $yearId => $classes) {
            $allClassIds = $allClassIds->merge($classes->keys());
        }
        $allClassIds = $allClassIds->unique();

        $classes = Classes::query()
            ->select(['id', 'name', 'program_id'])
            ->with('program:id,name')
            ->whereIn('id', $allClassIds)
            ->when($this->program_id, fn ($q) => $q->where('program_id', $this->program_id))
            ->get()
            ->keyBy('id');

        $homeroomTeachers = HomeroomTeacher::query()
            ->select(['id', 'user_id', 'class_id', 'academic_year_id'])
            ->with('user:id,name')
            ->whereIn('academic_year_id', $years->pluck('id'))
            ->whereIn('class_id', $allClassIds)
            ->get()
            ->groupBy(['academic_year_id', 'class_id']);

        $tree = [];
        $this->treeYearIds = [];
        $this->treeClassIds = [];
        $this->expandedYearIds = [];

        foreach ($years as $year) {
            $yearClassesData = $classLearners->get($year['id'], collect());
            $yearHomeroomTeachers = $homeroomTeachers->get($year['id'], collect());
            $yearClasses = [];

            foreach ($yearClassesData as $classId => $cls) {
                $class = $classes->get($classId);
                if (! $class) {
                    continue;
                }

                $learners = $cls->map(fn ($cl) => $cl->learner)->filter()->values();
                $teacherNames = $yearHomeroomTeachers
                    ->get($classId, collect())
                    ->map(fn (HomeroomTeacher $assignment): ?string => $assignment->user?->name)
                    ->filter()
                    ->values()
                    ->all();

                $yearClasses[] = [
                    'class' => $class,
                    'learners' => $learners,
                    'homeroomTeachers' => $teacherNames,
                ];

                // Proses penjumlahan angka
                $this->totalLearners += $learners->count();
                $this->totalClasses++;
            }

            if (! empty($yearClasses)) {
                $totalLearnersInYear = collect($yearClasses)->sum(fn ($cg) => count($cg['learners']));
                $yearId = (int) $year['id'];

                $tree[] = [
                    'year' => (new AcademicYear)->newFromBuilder($year),
                    'classes' => $yearClasses,
                    'totalLearners' => $totalLearnersInYear,
                ];

                $this->treeYearIds[] = $yearId;

                if ($year['is_active']) {
                    $this->expandedYearIds[] = $yearId;
                }

                foreach ($yearClasses as $yearClass) {
                    $this->treeClassIds[] = (int) $yearClass['class']->getKey();
                }
            }
        }

        $this->treeClassIds = array_values(array_unique($this->treeClassIds));
        $this->treeData = $tree;
    }
}

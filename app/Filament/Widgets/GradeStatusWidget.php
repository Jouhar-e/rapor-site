<?php

namespace App\Filament\Widgets;

use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Semester;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class GradeStatusWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.grade-status';

    public string $programFilter = 'Semua';

    public function getColumnSpan(): int|string|array
    {
        return [
            'default' => 'full',
            'md' => 2,
            'xl' => 6,
        ];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    protected function getViewData(): array
    {
        $activeSemester = Semester::whereHas(
            'academicYear',
            fn ($q) => $q->where('is_active', true)
        )->where('is_active', true)->first();

        if (! $activeSemester) {
            return ['classes' => collect(), 'semesterName' => null];
        }

        $classes = Classes::where('status', 'aktif')
            ->where('is_archived', false)
            ->with('program', 'phase')
            ->get();
        $classes = $classes->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $learnersByClass = ClassLearner::whereIn('class_id', $classes->pluck('id'))
            ->where('academic_year_id', $activeSemester->academic_year_id)
            ->get(['class_id', 'learner_id'])
            ->groupBy('class_id');

        $learnerIds = $learnersByClass->flatten()->pluck('learner_id')->unique()->filter()->all();

        $gradeStatuses = Grade::whereIn('learner_id', $learnerIds)
            ->where('semester_id', $activeSemester->id)
            ->get(['learner_id', 'status'])
            ->groupBy('learner_id');

        $rows = $classes->map(function ($class) use ($learnersByClass, $gradeStatuses) {
            $ids = $learnersByClass->get($class->id, collect())
                ->pluck('learner_id')
                ->unique()
                ->filter()
                ->values();

            $totalLearners = $ids->count();
            $statusesByLearner = $gradeStatuses->toBase()->only($ids->all());

            $completedLearners = $statusesByLearner->filter(
                fn ($rows) => $rows->pluck('status')->intersect(['published', 'locked'])->isNotEmpty()
            )->count();

            $draftLearners = $statusesByLearner->filter(
                fn ($rows) => $rows->pluck('status')->contains('draft')
                    && $rows->pluck('status')->intersect(['published', 'locked'])->isEmpty()
            )->count();

            $notStarted = max(0, $totalLearners - $completedLearners - $draftLearners);
            $percentage = $totalLearners > 0 ? round(($completedLearners / $totalLearners) * 100) : 0;

            $status = match (true) {
                $percentage >= 100 => 'complete',
                $percentage > 0 => 'partial',
                default => 'empty',
            };

            return [
                'id' => $class->id,
                'name' => $class->name,
                'program' => $class->program?->name,
                'phase' => $class->phase?->name,
                'total_learners' => $totalLearners,
                'completed' => $completedLearners,
                'draft' => $draftLearners,
                'not_started' => $notStarted,
                'percentage' => $percentage,
                'status' => $status,
                'status_color' => match ($status) {
                    'complete' => 'success',
                    'partial' => 'warning',
                    default => 'gray',
                },
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        if ($this->programFilter !== 'Semua') {
            $rows = $rows->filter(
                fn (array $row): bool => str_contains((string) ($row['program'] ?? ''), $this->programFilter)
            )->values();
        }

        return [
            'classes' => $rows,
            'semesterName' => $activeSemester->name,
        ];
    }
}

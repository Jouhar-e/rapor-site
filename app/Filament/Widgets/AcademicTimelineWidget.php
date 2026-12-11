<?php

namespace App\Filament\Widgets;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Semester;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class AcademicTimelineWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.academic-timeline';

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
        $years = AcademicYear::with('semesters')
            ->orderBy('start_date', 'desc')
            ->get();

        $activeSemester = Semester::whereHas(
            'academicYear',
            fn ($q) => $q->where('is_active', true)
        )->where('is_active', true)->first();

        $allSemesterIds = $years->flatMap(fn ($year) => $year->semesters->pluck('id'))->all();

        $gradeStats = $allSemesterIds !== []
            ? Grade::whereIn('semester_id', $allSemesterIds)
                ->selectRaw("semester_id, COUNT(*) AS total, SUM(CASE WHEN status IN ('published', 'locked') THEN 1 ELSE 0 END) AS completed")
                ->groupBy('semester_id')
                ->get()
                ->keyBy('semester_id')
            : collect();

        $timeline = $years->map(function ($year) use ($activeSemester, $gradeStats) {
            $semesters = $year->semesters->map(function ($sem) use ($activeSemester, $gradeStats) {
                $stats = $gradeStats->get($sem->id);
                $gradeCount = (int) ($stats?->total ?? 0);
                $completedCount = (int) ($stats?->completed ?? 0);
                $percentage = $gradeCount > 0 ? round(($completedCount / $gradeCount) * 100) : 0;

                return [
                    'id' => $sem->id,
                    'name' => $sem->name,
                    'is_active' => $activeSemester && $sem->id === $activeSemester->id,
                    'grade_percentage' => $percentage,
                    'status_color' => match (true) {
                        $percentage >= 100 => 'success',
                        $percentage > 0 => 'warning',
                        default => 'danger',
                    },
                ];
            });

            return [
                'id' => $year->id,
                'name' => $year->name,
                'is_active' => $year->is_active,
                'start_date' => $year->start_date?->format('d M Y'),
                'end_date' => $year->end_date?->format('d M Y'),
                'semesters' => $semesters,
            ];
        });

        return [
            'timeline' => $timeline,
            'activeSemester' => $activeSemester?->name,
        ];
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Learner;
use App\Models\Tutor;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class AdminStatsCardsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.admin-stats-cards';

    public function getColumnSpan(): int|string|array
    {
        return ['default' => 'full'];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    protected function getViewData(): array
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();

        $tutorStats = Tutor::selectRaw(
            'COUNT(*) as total, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as new_count',
            [$startOfMonth, $now],
        )->first();

        $learnerStats = Learner::selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as new_count, SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as active_count, SUM(CASE WHEN status = 'alumni' THEN 1 ELSE 0 END) as alumni_count",
            [$startOfMonth, $now],
        )->first();

        $newTutors = (int) ($tutorStats?->new_count ?? 0);
        $newLearners = (int) ($learnerStats?->new_count ?? 0);
        $totalTutors = (int) ($tutorStats?->total ?? 0);
        $totalLearners = (int) ($learnerStats?->total ?? 0);
        $activeLearners = (int) ($learnerStats?->active_count ?? 0);
        $totalAlumni = (int) ($learnerStats?->alumni_count ?? 0);

        return [
            'cards' => [
                [
                    'icon' => 'heroicon-o-users',
                    'label' => 'Total Tutor',
                    'value' => $totalTutors,
                    'trend' => $newTutors > 0 ? "+{$newTutors} bulan ini" : 'Tidak ada tambahan',
                    'trend_color' => $newTutors > 0 ? 'success' : 'gray',
                    'trend_icon' => $newTutors > 0 ? 'heroicon-o-arrow-trending-up' : null,
                    'color' => 'success',
                ],
                [
                    'icon' => 'heroicon-o-user-group',
                    'label' => 'Total Warga Belajar',
                    'value' => $totalLearners,
                    'trend' => $newLearners > 0 ? "+{$newLearners} bulan ini" : 'Tidak ada tambahan',
                    'trend_color' => $newLearners > 0 ? 'success' : 'gray',
                    'trend_icon' => $newLearners > 0 ? 'heroicon-o-arrow-trending-up' : null,
                    'color' => 'info',
                ],
                [
                    'icon' => 'heroicon-o-check-circle',
                    'label' => 'Warga Aktif',
                    'value' => $activeLearners,
                    'trend' => $totalLearners > 0 ? round(($activeLearners / max(1, $totalLearners)) * 100).'% aktif' : 'Tidak ada data',
                    'trend_color' => 'info',
                    'trend_icon' => null,
                    'color' => 'warning',
                ],
                [
                    'icon' => 'heroicon-o-academic-cap',
                    'label' => 'Total Alumni',
                    'value' => $totalAlumni,
                    'trend' => $totalAlumni > 0 ? "{$totalAlumni} tercatat" : 'Belum ada alumni',
                    'trend_color' => 'gray',
                    'trend_icon' => null,
                    'color' => 'primary',
                ],
            ],
        ];
    }
}

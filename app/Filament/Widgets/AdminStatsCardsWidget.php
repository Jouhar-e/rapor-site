<?php

namespace App\Filament\Widgets;

use App\Models\Learner;
use App\Models\Tutor;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class AdminStatsCardsWidget extends Widget
{
    protected string $view = 'filament.widgets.admin-stats-cards';

    public function getColumnSpan(): int|string|array
    {
        return 'full';
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    protected function getViewData(): array
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        $newTutors = Tutor::whereBetween('created_at', [$startOfMonth, $now])->count();
        $newLearners = Learner::whereBetween('created_at', [$startOfMonth, $now])->count();
        $totalTutors = Tutor::count();
        $activeLearners = Learner::where('status', 'aktif')->count();
        $totalAlumni = Learner::where('status', 'alumni')->count();

        return [
            'cards' => [
                [
                    'icon' => 'heroicon-o-users',
                    'label' => 'Total Tutor',
                    'value' => $totalTutors,
                    'trend' => $newTutors > 0 ? "+{$newTutors} bulan ini" : 'Tidak ada tambahan',
                    'color' => 'success',
                ],
                [
                    'icon' => 'heroicon-o-user-group',
                    'label' => 'Total Warga Belajar',
                    'value' => $activeLearners,
                    'trend' => $newLearners > 0 ? "+{$newLearners} bulan ini" : 'Tidak ada tambahan',
                    'color' => 'info',
                ],
                [
                    'icon' => 'heroicon-o-check-circle',
                    'label' => 'Warga Aktif',
                    'value' => $activeLearners,
                    'trend' => $activeLearners > 0 ? round(($activeLearners / max(1, $activeLearners + $totalAlumni)) * 100).'% aktif' : 'Tidak ada data',
                    'color' => 'warning',
                ],
                [
                    'icon' => 'heroicon-o-academic-cap',
                    'label' => 'Total Alumni',
                    'value' => $totalAlumni,
                    'trend' => $totalAlumni > 0 ? "{$totalAlumni} tercatat" : 'Belum ada alumni',
                    'color' => 'primary',
                ],
            ],
        ];
    }
}

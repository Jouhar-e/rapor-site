<?php

namespace App\Filament\Widgets;

use App\Services\DashboardService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class TutorStatsOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected function getColumns(): int|array
    {
        return ['sm' => 1, 'md' => 2, 'xl' => 4];
    }

    public function getColumnSpan(): int|string|array
    {
        return ['default' => 'full'];
    }

    protected function getStats(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $stats = once(fn (): array => app(DashboardService::class)->getTutorStats($user));

        return [
            Stat::make('Total Kelas', $stats['total_classes'])
                ->description('Kelas yang diampu')
                ->icon('heroicon-o-building-library')
                ->color('info'),
            Stat::make('Warga Belajar', $stats['total_learners'])
                ->description('Warga binaan')
                ->icon('heroicon-o-users')
                ->color('success'),
            Stat::make('Nilai Perlu Dilengkapi', $stats['pending_grades'])
                ->description('Nilai masih draft')
                ->icon('heroicon-o-document-text')
                ->color('warning'),
            Stat::make('WB Tanpa Absensi', $stats['incomplete_attendance'])
                ->description('Belum ada catatan absensi')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('danger'),
        ];
    }

    public static function canView(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('tutor') || $user->hasRole('admin');
    }
}

<?php

namespace App\Filament\Widgets;

use App\Services\DashboardService;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class GradeDistributionChart extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Distribusi Nilai';

    protected ?string $maxHeight = '275px';

    public function getColumnSpan(): int|string|array
    {
        return [
            'default' => 'full',
            'md' => 2,
            'xl' => 6,
        ];
    }

    protected function getData(): array
    {
        /** @var array{learner_by_program: array<string, int>, grade_distribution: array<string, int>} $chartData */
        $chartData = once(fn (): array => app(DashboardService::class)->getAdminCharts());
        $gradeDistribution = $chartData['grade_distribution'];
        $palette = [Color::Emerald[500], Color::Blue[500], Color::Amber[500], Color::Red[500], Color::Purple[500], Color::Sky[500]];
        $backgroundColors = [];

        foreach (array_values($gradeDistribution) as $index => $value) {
            $backgroundColors[] = $palette[$index % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Nilai',
                    'data' => array_values($gradeDistribution),
                    'backgroundColor' => $backgroundColors,
                ],
            ],
            'labels' => array_keys($gradeDistribution),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true],
                ],
            ],
            'cutout' => '65%',
        ];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }
}

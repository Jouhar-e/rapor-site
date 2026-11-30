<?php

namespace App\Filament\Widgets;

use App\Services\DashboardService;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class AdminCharts extends ChartWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Distribusi Program';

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
        $learnerByProgram = $chartData['learner_by_program'];
        $palette = [Color::Blue[500], Color::Emerald[500], Color::Amber[500], Color::Sky[500], Color::Rose[500], Color::Blue[400]];
        $backgroundColors = [];

        foreach (array_values($learnerByProgram) as $index => $value) {
            $backgroundColors[] = $palette[$index % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Warga Belajar',
                    'data' => array_values($learnerByProgram),
                    'backgroundColor' => $backgroundColors,
                    'borderRadius' => 4,
                ],
            ],
            'labels' => array_keys($learnerByProgram),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['stepSize' => 1],
                ],
            ],
        ];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }
}

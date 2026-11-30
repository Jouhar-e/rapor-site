<?php

namespace App\Filament\Widgets;

use App\Models\Learner;
use App\Models\Tutor;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

class PopulationStripWidget extends Widget
{
    protected string $view = 'filament.widgets.population-strip';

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
        $learners = Learner::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'alumni' THEN 1 ELSE 0 END) as alumni")
            ->first();

        return [
            'population' => [
                ['label' => 'Warga Belajar', 'value' => Number::format((int) ($learners->total ?? 0))],
                ['label' => 'Aktif', 'value' => Number::format((int) ($learners->active ?? 0))],
                ['label' => 'Tutor', 'value' => Number::format(Tutor::count())],
                ['label' => 'Alumni', 'value' => Number::format((int) ($learners->alumni ?? 0))],
            ],
        ];
    }
}

<?php

namespace App\Filament\Concerns;

use App\Models\Classes;
use App\Models\HomeroomTeacher;
use Filament\Facades\Filament;

trait ResolvesHomeroomClasses
{
    /**
     * Kembalikan daftar ID kelas yang boleh diakses user saat ini.
     *
     * @return array<int, int|string>
     */
    protected function resolveAccessibleClassIds(?int $requestedClassId = null): array
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return $requestedClassId ? [$requestedClassId] : Classes::pluck('id')->toArray();
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)
            ->pluck('class_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($requestedClassId) {
            return in_array($requestedClassId, $homeroomClassIds, true) ? [$requestedClassId] : [];
        }

        return $homeroomClassIds;
    }
}

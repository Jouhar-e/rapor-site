<?php

namespace App\Filament\Concerns;

use App\Models\Classes;
use App\Models\HomeroomTeacher;
use Illuminate\Support\Facades\Auth;

trait ScopesImportClass
{
    /**
     * Isi state awal form dengan class_id default jika tutor hanya mengampu 1 kelas.
     */
    protected function initializeClassSelection(): void
    {
        $user = Auth::user();
        $defaultClassId = null;

        if ($user && ! $user->hasRole('admin')) {
            $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

            if ($homeroomClassIds->count() === 1) {
                $defaultClassId = (int) $homeroomClassIds->first();
            }
        }

        $this->form->fill([
            'class_id' => $defaultClassId,
        ]);
    }

    /**
     * Kembalikan daftar kelas yang boleh diakses pada form import sesuai role user.
     *
     * @return array<int|string, string>
     */
    protected function getAccessibleClassOptions(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return Classes::orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        if ($homeroomClassIds->isEmpty()) {
            return [];
        }

        return Classes::whereIn('id', $homeroomClassIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * Periksa apakah class_id termasuk dalam hak akses user saat ini.
     */
    protected function hasAccessToClass(mixed $classId): bool
    {
        if (! filled($classId)) {
            return false;
        }

        $accessibleClassIds = array_map('intval', array_keys($this->getAccessibleClassOptions()));

        return in_array((int) $classId, $accessibleClassIds, true);
    }
}

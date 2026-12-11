<?php

namespace App\Policies\Concerns;

use App\Models\ClassLearner;
use App\Models\User;

trait ScopesToHomeroomClass
{
    /**
     * Pastikan user non-admin adalah wali kelas siswa pada tahun ajaran terkait.
     */
    protected function canAccessLearnerRecord(User $user, int $learnerId, int $academicYearId): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return ClassLearner::query()
            ->where('learner_id', $learnerId)
            ->where('academic_year_id', $academicYearId)
            ->whereIn('class_id', $user->homeroomTeachers()->select('class_id'))
            ->exists();
    }
}

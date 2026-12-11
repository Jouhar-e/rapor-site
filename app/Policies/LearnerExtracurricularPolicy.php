<?php

namespace App\Policies;

use App\Models\LearnerExtracurricular;
use App\Models\User;
use App\Policies\Concerns\ScopesToHomeroomClass;

class LearnerExtracurricularPolicy
{
    use ScopesToHomeroomClass;

    public function viewAny(User $user): bool
    {
        return $user->can('learner-extracurricular.view');
    }

    public function view(User $user, LearnerExtracurricular $learnerExtracurricular): bool
    {
        return $user->can('learner-extracurricular.view')
            && $this->canAccessLearnerRecord(
                $user,
                (int) $learnerExtracurricular->learner_id,
                (int) $learnerExtracurricular->academic_year_id,
            );
    }

    public function create(User $user): bool
    {
        return $user->can('learner-extracurricular.create');
    }

    public function update(User $user, LearnerExtracurricular $learnerExtracurricular): bool
    {
        return $user->can('learner-extracurricular.edit')
            && $this->canAccessLearnerRecord(
                $user,
                (int) $learnerExtracurricular->learner_id,
                (int) $learnerExtracurricular->academic_year_id,
            );
    }

    public function delete(User $user, LearnerExtracurricular $learnerExtracurricular): bool
    {
        return $user->can('learner-extracurricular.delete')
            && $this->canAccessLearnerRecord(
                $user,
                (int) $learnerExtracurricular->learner_id,
                (int) $learnerExtracurricular->academic_year_id,
            );
    }

    public function restore(User $user, LearnerExtracurricular $learnerExtracurricular): bool
    {
        return false;
    }

    public function forceDelete(User $user, LearnerExtracurricular $learnerExtracurricular): bool
    {
        return false;
    }
}

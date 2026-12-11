<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;
use App\Policies\Concerns\ScopesToHomeroomClass;

class GradePolicy
{
    use ScopesToHomeroomClass;

    public function viewAny(User $user): bool
    {
        return $user->can('grade.view');
    }

    public function view(User $user, Grade $grade): bool
    {
        return $user->can('grade.view')
            && $this->canAccessLearnerRecord($user, (int) $grade->learner_id, (int) $grade->academic_year_id);
    }

    public function create(User $user): bool
    {
        return $user->can('grade.create');
    }

    public function update(User $user, Grade $grade): bool
    {
        if ($grade->status === 'locked') {
            return false;
        }

        return $user->can('grade.edit')
            && $this->canAccessLearnerRecord($user, (int) $grade->learner_id, (int) $grade->academic_year_id);
    }

    public function delete(User $user, Grade $grade): bool
    {
        return $user->can('grade.delete')
            && $this->canAccessLearnerRecord($user, (int) $grade->learner_id, (int) $grade->academic_year_id);
    }

    public function publish(User $user): bool
    {
        return $user->can('grade.publish');
    }

    public function lock(User $user): bool
    {
        return $user->can('grade.lock');
    }

    public function restore(User $user, Grade $grade): bool
    {
        return false;
    }

    public function forceDelete(User $user, Grade $grade): bool
    {
        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;
use App\Policies\Concerns\ScopesToHomeroomClass;

class AttendancePolicy
{
    use ScopesToHomeroomClass;

    public function viewAny(User $user): bool
    {
        return $user->can('attendance.view');
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->can('attendance.view')
            && $this->canAccessLearnerRecord($user, (int) $attendance->learner_id, (int) $attendance->academic_year_id);
    }

    public function create(User $user): bool
    {
        return $user->can('attendance.create');
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->can('attendance.edit')
            && $this->canAccessLearnerRecord($user, (int) $attendance->learner_id, (int) $attendance->academic_year_id);
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->can('attendance.delete')
            && $this->canAccessLearnerRecord($user, (int) $attendance->learner_id, (int) $attendance->academic_year_id);
    }

    public function restore(User $user, Attendance $attendance): bool
    {
        return false;
    }

    public function forceDelete(User $user, Attendance $attendance): bool
    {
        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\HomeroomNote;
use App\Models\User;
use App\Policies\Concerns\ScopesToHomeroomClass;

class HomeroomNotePolicy
{
    use ScopesToHomeroomClass;

    public function viewAny(User $user): bool
    {
        return $user->can('homeroom-note.view');
    }

    public function view(User $user, HomeroomNote $homeroomNote): bool
    {
        return $user->can('homeroom-note.view')
            && $this->canAccessLearnerRecord($user, (int) $homeroomNote->learner_id, (int) $homeroomNote->academic_year_id);
    }

    public function create(User $user): bool
    {
        return $user->can('homeroom-note.create');
    }

    public function update(User $user, HomeroomNote $homeroomNote): bool
    {
        return $user->can('homeroom-note.edit')
            && $this->canAccessLearnerRecord($user, (int) $homeroomNote->learner_id, (int) $homeroomNote->academic_year_id);
    }

    public function delete(User $user, HomeroomNote $homeroomNote): bool
    {
        return $user->can('homeroom-note.delete')
            && $this->canAccessLearnerRecord($user, (int) $homeroomNote->learner_id, (int) $homeroomNote->academic_year_id);
    }

    public function restore(User $user, HomeroomNote $homeroomNote): bool
    {
        return false;
    }

    public function forceDelete(User $user, HomeroomNote $homeroomNote): bool
    {
        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\ClassLearner;
use App\Models\User;

class ClassLearnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('placement.view');
    }

    public function view(User $user, ClassLearner $classLearner): bool
    {
        return $user->can('placement.view');
    }

    public function create(User $user): bool
    {
        return $user->can('placement.create');
    }

    public function update(User $user, ClassLearner $classLearner): bool
    {
        return $user->can('placement.edit');
    }

    public function delete(User $user, ClassLearner $classLearner): bool
    {
        return $user->can('placement.delete');
    }

    public function restore(User $user, ClassLearner $classLearner): bool
    {
        return false;
    }

    public function forceDelete(User $user, ClassLearner $classLearner): bool
    {
        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperAdmin() || $actor->isSchoolAdmin();
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->isSchoolAdmin()
            && $actor->school_id !== null
            && (int) $actor->school_id === (int) $target->school_id;
    }

    public function create(User $actor): bool
    {
        return $actor->isSuperAdmin() || ($actor->isSchoolAdmin() && $actor->school_id !== null);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->view($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        if ((int) $actor->id === (int) $target->id) {
            return false;
        }

        return $this->view($actor, $target);
    }
}

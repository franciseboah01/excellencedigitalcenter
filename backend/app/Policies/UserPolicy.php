<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('users');
    }

    public function create(User $actor): bool
    {
        return $actor->canAccessAdminSection('users');
    }

    public function createAdmin(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->canAccessAdminSection('users')) {
            return false;
        }

        if (in_array($target->role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
            return $actor->isSuperAdmin();
        }

        return true;
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }

        return $this->update($actor, $target);
    }
}

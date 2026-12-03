<?php

namespace App\Policies;

use App\Models\Formation;
use App\Models\User;

class FormationPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('formations');
    }

    public function create(User $actor): bool
    {
        return $actor->canAccessAdminSection('formations') && ! $actor->isInstructor();
    }

    public function update(User $actor, Formation $formation): bool
    {
        if (! $actor->canAccessAdminSection('formations')) {
            return false;
        }

        if ($actor->isInstructor()) {
            return in_array($formation->id, $actor->assignedFormationIds(), true);
        }

        return true;
    }

    public function delete(User $actor, Formation $formation): bool
    {
        return $this->create($actor);
    }
}

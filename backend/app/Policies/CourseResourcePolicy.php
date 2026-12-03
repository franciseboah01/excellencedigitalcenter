<?php

namespace App\Policies;

use App\Models\CourseResource;
use App\Models\User;

class CourseResourcePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('courses');
    }

    public function create(User $actor): bool
    {
        return $actor->canAccessAdminSection('courses');
    }

    public function update(User $actor, CourseResource $course): bool
    {
        if (! $actor->canAccessAdminSection('courses')) {
            return false;
        }

        if ($actor->isInstructor()) {
            return in_array((int) $course->formation_id, $actor->assignedFormationIds(), true);
        }

        return true;
    }

    public function delete(User $actor, CourseResource $course): bool
    {
        return $this->update($actor, $course);
    }
}

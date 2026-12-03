<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('quizzes');
    }

    public function create(User $actor): bool
    {
        return $actor->canAccessAdminSection('quizzes');
    }

    public function update(User $actor, Quiz $quiz): bool
    {
        if (! $actor->canAccessAdminSection('quizzes')) {
            return false;
        }

        if ($actor->isInstructor()) {
            return in_array((int) $quiz->formation_id, $actor->assignedFormationIds(), true);
        }

        return true;
    }

    public function delete(User $actor, Quiz $quiz): bool
    {
        return $this->update($actor, $quiz);
    }
}

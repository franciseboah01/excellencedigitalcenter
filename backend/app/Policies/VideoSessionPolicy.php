<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VideoSession;

class VideoSessionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('video_sessions');
    }

    public function create(User $actor): bool
    {
        return $actor->canAccessAdminSection('video_sessions');
    }

    public function update(User $actor, VideoSession $videoSession): bool
    {
        if (! $actor->canAccessAdminSection('video_sessions')) {
            return false;
        }

        if ($actor->isInstructor()) {
            return in_array((int) $videoSession->formation_id, $actor->assignedFormationIds(), true);
        }

        return true;
    }

    public function delete(User $actor, VideoSession $videoSession): bool
    {
        return $this->update($actor, $videoSession);
    }
}

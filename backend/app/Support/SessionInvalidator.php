<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionInvalidator
{
    /**
     * Invalide toutes les sessions web d'un utilisateur (sauf éventuellement la session courante).
     */
    public static function invalidateForUser(User $user, ?string $exceptSessionId = null): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->when($exceptSessionId !== null && $exceptSessionId !== '', fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}

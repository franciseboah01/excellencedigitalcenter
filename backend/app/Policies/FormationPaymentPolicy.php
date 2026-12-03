<?php

namespace App\Policies;

use App\Models\FormationPayment;
use App\Models\User;

class FormationPaymentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canAccessAdminSection('payments');
    }

    public function view(User $actor, FormationPayment $payment): bool
    {
        if ($actor->canAccessAdminSection('payments')) {
            return true;
        }

        return (int) $payment->user_id === (int) $actor->id;
    }

    public function updateStatus(User $actor, FormationPayment $payment): bool
    {
        return $actor->canAccessAdminSection('payments') && ! $actor->isInstructor();
    }
}

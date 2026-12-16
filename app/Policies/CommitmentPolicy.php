<?php

namespace App\Policies;

use App\Models\Commitment;
use App\Models\User;

class CommitmentPolicy
{
    /**
     * Providers may only update their OWN commitments (FR8/TC03).
     */
    public function manage(User $user, Commitment $commitment): bool
    {
        return $user->isProvider() && $commitment->provider_id === $user->user_id;
    }
}

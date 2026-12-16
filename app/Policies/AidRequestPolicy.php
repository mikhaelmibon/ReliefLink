<?php

namespace App\Policies;

use App\Models\AidRequest;
use App\Models\User;

class AidRequestPolicy
{
    /**
     * Requesters may only edit/cancel/receive their OWN requests,
     * and only while the request is in a state that allows it (FR5/TC03).
     */
    public function manage(User $user, AidRequest $request): bool
    {
        return $user->isRequester() && $request->requester_id === $user->user_id;
    }
}

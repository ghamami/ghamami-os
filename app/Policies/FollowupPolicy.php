<?php

namespace App\Policies;

use App\Models\Followup;
use App\Models\User;

class FollowupPolicy
{
    public function update(User $user, Followup $followup): bool
    {
        return $user->isAdmin() || $followup->user_id === $user->id;
    }
}

<?php

namespace App\Policies;

use App\Models\DailyGoal;
use App\Models\User;

class DailyGoalPolicy
{
    public function view(User $user, DailyGoal $goal): bool
    {
        return $goal->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail() && $user->profile()->exists();
    }
}

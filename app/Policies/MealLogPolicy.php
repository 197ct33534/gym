<?php

namespace App\Policies;

use App\Models\MealLog;
use App\Models\User;

class MealLogPolicy
{
    public function view(User $user, MealLog $meal): bool
    {
        return $meal->user_id === $user->id;
    }

    public function update(User $user, MealLog $meal): bool
    {
        return $this->view($user, $meal);
    }
}

<?php

namespace App\Actions;

use App\Models\DailyGoal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetGoals
{
    public function handle(User $user, array $values): DailyGoal
    {
        return DB::transaction(function () use ($user, $values) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $values['timezone'] = $profile->timezone;
            $values['revision'] = 1 + (int) $user->goals()->where('effective_on', $values['effective_on'])->max('revision');

            return $user->goals()->create($values);
        }, 3);
    }
}

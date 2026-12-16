<?php

namespace App\Queries;

use App\Models\DailyGoal;
use App\Models\User;

class HabitDay
{
    public function read(User $user, string $date, ?DailyGoal $goal): array
    {
        $habit = $user->habits()->where('logged_on', $date)->first();
        $water = $user->water()->where('logged_on', $date)->selectRaw('SUM(volume_ml) AS amount')->first()->amount;
        $values = ['water_ml' => $water === null ? null : (int) $water, 'sleep_minutes' => $habit?->sleep_minutes, 'active_minutes' => $habit?->active_minutes];
        $result = [];
        foreach ($values as $field => $value) {
            $target = $goal?->$field;
            $result[$field] = ['value' => $value, 'target' => $target, 'met' => $target !== null && $value !== null ? $value >= $target : null];
        }

        return $result;
    }
}

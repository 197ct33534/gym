<?php

namespace App\Queries;

use App\Models\User;
use Carbon\CarbonImmutable;

class TrainingMatrix
{
    public function read(User $user, string $date): array
    {
        $end = CarbonImmutable::parse($date, 'UTC');
        $start = $end->subDays(89);
        $today = now($user->profile->timezone)->toDateString();
        $range = [$start->toDateString(), $date];
        $done = $user->workouts()->completed()->whereBetween('logged_on', $range)->distinct()->pluck('logged_on')->flip();
        $plans = $user->workoutPlans()->where('valid_from', '<=', $date)->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', $range[0]))->get(['weekday', 'valid_from', 'valid_until']);
        $cells = [];
        for ($i = 0; $i < 90; $i++) {
            $day = $start->addDays($i);
            $key = $day->toDateString();
            $active = $plans->filter(fn ($plan) => $plan->valid_from <= $key && (! $plan->valid_until || $key < $plan->valid_until));
            $cells[$key] = match (true) {
                $key > $today => 'future',
                $done->has($key) => 'done',
                $active->isEmpty() => 'empty',
                ! $active->contains('weekday', $day->isoWeekday()) => 'rest',
                default => 'planned',
            };
        }

        return ['cells' => $cells, 'count' => count(array_keys($cells, 'done', true)), 'start' => $start->format('d/m/Y'), 'end' => $end->format('d/m/Y')];
    }
}

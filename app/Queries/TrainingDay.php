<?php

namespace App\Queries;

use App\Models\User;
use Carbon\CarbonImmutable;

class TrainingDay
{
    public function read(User $user, string $date): array
    {
        $day = CarbonImmutable::parse($date, 'UTC');
        $plan = $user->workoutPlans()->active($date)->where('weekday', $day->isoWeekday())->withCount('lines')->withSum('lines', 'sets')->first();
        $logs = $user->workouts()->where('logged_on', $date)->withCount('sets')->orderBy('id')->get();
        $sessions = $logs->map(fn ($log) => [
            'id' => $log->id, 'title' => $log->plan_snapshot['title'], 'sets' => $log->sets_count,
            'completed' => $log->finished_at !== null && $log->sets_count > 0,
        ]);
        $weekStart = $day->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $completed = $user->workouts()->completed()->whereBetween('logged_on', [$weekStart, $date])->count();
        $active = $date === now($user->profile->timezone)->toDateString() ? $user->workouts()->whereNull('finished_at')->first() : null;

        return [
            'next_start' => $plan ? null : $user->workoutPlans()->where('valid_from', '>', $date)->min('valid_from'),
            'plan' => $plan?->only(['id', 'title', 'lines_count', 'lines_sum_sets']),
            'scheduled' => $plan !== null || $user->workoutPlans()->active($date)->exists(),
            'sessions' => $sessions, 'active_id' => $active?->id,
            'active_title' => $active?->plan_snapshot['title'] ?? null, 'active_date' => $active?->logged_on,
            'plan_completed' => $plan && $logs->contains(fn ($log) => $log->workout_plan_id === $plan->id && $log->finished_at !== null && $log->sets_count > 0),
            'completed' => $sessions->where('completed', true)->count(),
            'week_completed' => $completed, 'week_goal' => $user->profile->sessions_per_week,
        ];
    }
}

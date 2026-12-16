<?php

namespace App\Queries;

use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutSet;
use Illuminate\Support\Collection;

class PreviousSets
{
    public function forSession(User $user, WorkoutLog $log): Collection
    {
        $exerciseIds = array_column($log->plan_snapshot['lines'], 'exercise_id');
        $prior = $user->workouts()->completed()->where('finished_at', '<=', $log->started_at)->where('id', '!=', $log->id)->select('id');
        $latest = WorkoutSet::whereIn('workout_log_id', $prior)
            ->whereIn('exercise_id', $exerciseIds)
            ->selectRaw('exercise_id, MAX(workout_log_id) AS session_id')->groupBy('exercise_id');

        return WorkoutSet::joinSub($latest, 'prior', function ($join) {
            $join->on('prior.session_id', '=', 'workout_sets.workout_log_id')->on('prior.exercise_id', '=', 'workout_sets.exercise_id');
        })->select('workout_sets.*')->orderBy('position')->get()->groupBy('exercise_id')->map(fn ($sets) => $sets->keyBy('set_no'));
    }
}

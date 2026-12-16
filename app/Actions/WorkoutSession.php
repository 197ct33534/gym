<?php

namespace App\Actions;

use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkoutSession
{
    public function start(User $user, int $planId): WorkoutLog
    {
        return DB::transaction(function () use ($user, $planId) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $date = now($profile->timezone)->toDateString();
            $active = $user->workouts()->whereNull('finished_at')->first();
            if ($active) {
                if ($active->workout_plan_id === $planId) {
                    return $active;
                }
                throw ValidationException::withMessages(['session' => 'Hãy hoàn tất hoặc hủy buổi đang tập trước.']);
            }
            $plan = $user->workoutPlans()->active($date)->with('lines.exercise')->findOrFail($planId);
            $snapshot = $plan->only(['title', 'weekday']);
            foreach ($plan->lines as $line) {
                $snapshot['lines'][$line->position] = $line->only(['position', 'exercise_id', 'sets', 'reps', 'load_kg', 'rest_seconds']) + [
                    'name' => $line->exercise->name, 'muscle_group' => $line->exercise->muscle_group, 'instructions' => $line->exercise->instructions ?: config('workouts.guides.'.$line->exercise->code),
                ];
            }

            return $user->workouts()->create(['workout_plan_id' => $planId, 'logged_on' => $date, 'timezone' => $profile->timezone, 'started_at' => now(), 'plan_snapshot' => $snapshot]);
        });
    }

    private function open(User $user, int $id): WorkoutLog
    {
        $log = $user->workouts()->lockForUpdate()->findOrFail($id);
        if ($log->finished_at) {
            throw ValidationException::withMessages(['session' => 'Buổi đã hoàn tất, không thể sửa hiệp.']);
        }

        return $log;
    }

    public function record(User $user, int $id, array $input, ?int $setId = null): WorkoutSet
    {
        return DB::transaction(function () use ($user, $id, $input, $setId) {
            $log = $this->open($user, $id);
            if ($setId !== null) {
                $set = $log->sets()->findOrFail($setId);
                $set->update($input);

                return $set;
            }
            $line = $log->plan_snapshot['lines'][(int) $input['position']] ?? null;
            if (! $line) {
                throw ValidationException::withMessages(['position' => 'Buổi này không có bài đó.']);
            }
            $same = $log->sets()->where('position', $input['position']);
            if ((clone $same)->where('set_no', $input['set_no'])->exists()) {
                throw ValidationException::withMessages(['set_no' => 'Hiệp đã được lưu. Hãy tải lại buổi tập.']);
            }
            if ($input['set_no'] != 1 + (int) $same->max('set_no')) {
                throw ValidationException::withMessages(['set_no' => 'Số hiệp không liên tiếp. Hãy tải lại buổi tập.']);
            }

            return $log->sets()->create(['exercise_id' => $line['exercise_id'], 'exercise_name' => $line['name']] + $input);
        });
    }

    public function remove(User $user, int $id, ?int $setId = null): void
    {
        DB::transaction(function () use ($user, $id, $setId) {
            if ($setId === null) {
                $user->workouts()->lockForUpdate()->findOrFail($id)->delete();

                return;
            }
            $log = $this->open($user, $id);
            $set = $log->sets()->findOrFail($setId);
            $set->delete();
            $later = $log->sets()->where('position', $set->position)->where('set_no', '>', $set->set_no)->get();
            foreach ($later as $next) {
                $next->decrement('set_no');
            }
        });
    }
}

<?php

namespace App\Actions;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkoutSchedule
{
    public function template(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->profile()->lockForUpdate()->firstOrFail();
            if ($user->workoutPlans()->whereNull('valid_until')->exists()) {
                throw ValidationException::withMessages(['weekday' => 'Đã có lịch. Hãy chỉnh từng ngày để giữ lịch hiện tại.']);
            }
            $library = Exercise::whereNull('user_id')->pluck('id', 'code');
            foreach (config('workouts.template') as $day => [$title,$codes]) {
                $lines = [];
                foreach ($codes as $code) {
                    if (! isset($library[$code])) {
                        throw ValidationException::withMessages(['lines' => 'Cần nạp thư viện bằng ExerciseSeeder.']);
                    }
                    $lines[] = ['exercise_id' => $library[$code], 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'load_kg' => null];
                }
                $this->save($user, ['weekday' => $day, 'title' => $title, 'lines' => $lines]);
            }
        });
    }

    public function save(User $user, ?array $input, ?int $id = null): ?WorkoutPlan
    {
        return DB::transaction(function () use ($user, $input, $id) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $day = now($profile->timezone)->toDateString();
            if ($id) {
                $old = $user->workoutPlans()->whereNull('valid_until')->findOrFail($id);
                $old->update(['valid_until' => $day]);
            }
            if (! $input) {
                return null;
            }
            if ($user->workoutPlans()->where('weekday', $input['weekday'])->active($day)->exists()) {
                throw ValidationException::withMessages(['weekday' => 'Ngày này đã có lịch. Hãy chọn ngày nghỉ hoặc sửa buổi hiện có.']);
            }
            $ids = array_unique(array_column($input['lines'], 'exercise_id'));
            if (Exercise::visible($user)->whereIn('id', $ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['lines' => 'Có bài tập không khả dụng.']);
            }
            $plan = $user->workoutPlans()->create(['title' => $input['title'], 'weekday' => $input['weekday'], 'valid_from' => $day, 'timezone' => $profile->timezone]);
            foreach ($input['lines'] as $i => $row) {
                $plan->lines()->create(['position' => $i + 1] + $row);
            }

            return $plan->load('lines.exercise');
        });
    }
}

<?php

namespace App\Actions;

use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinishWorkout
{
    public function handle(User $user, int $id): WorkoutLog
    {
        return DB::transaction(function () use ($user, $id) {
            $log = $user->workouts()->lockForUpdate()->findOrFail($id);
            if ($log->finished_at) {
                return $log;
            }
            if (! $log->sets()->exists()) {
                throw ValidationException::withMessages(['session' => 'Ghi ít nhất một hiệp để hoàn tất buổi tập.']);
            }
            $log->finished_at = now();
            $log->save();

            return $log;
        });
    }
}

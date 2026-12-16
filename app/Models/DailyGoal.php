<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyGoal extends Model
{
    protected $fillable = ['effective_on', 'revision', 'timezone', 'kcal_min', 'kcal_target', 'kcal_max', 'protein_min', 'protein_target', 'protein_max', 'carbs_target', 'fat_target', 'water_ml', 'sleep_minutes', 'active_minutes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function forDate(User $user, string $date): ?self
    {
        return $user->goals()->where('effective_on', '<=', $date)->orderByDesc('effective_on')->orderByDesc('revision')->first();
    }
}

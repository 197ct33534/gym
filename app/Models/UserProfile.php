<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $hidden = ['avatar_path'];

    protected $fillable = ['body_units', 'age', 'age_as_of', 'sex', 'height_cm', 'initial_kg', 'target_kg', 'activity_level', 'occupation', 'sessions_per_week', 'meals_per_day', 'budget', 'timezone'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

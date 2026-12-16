<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkoutLog extends Model
{
    use SoftDeletes;

    protected $fillable = ['workout_plan_id', 'logged_on', 'timezone', 'plan_snapshot', 'started_at'];

    protected $casts = ['plan_snapshot' => 'array', 'started_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(WorkoutPlan::class, 'workout_plan_id')->withTrashed();
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSet::class)->orderBy('position')->orderBy('set_no');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereNotNull('finished_at')->whereHas('sets');
    }
}

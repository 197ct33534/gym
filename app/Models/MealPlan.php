<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MealPlan extends Model
{
    use SoftDeletes;

    protected $fillable = ['week_start', 'title', 'timezone'];

    protected $casts = ['purchased' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealPlanItem::class)->orderBy('id');
    }

    public function dateFor(int $offset): string
    {
        return CarbonImmutable::parse($this->week_start, 'UTC')->addDays($offset)->toDateString();
    }
}

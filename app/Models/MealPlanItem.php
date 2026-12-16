<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MealPlanItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'meal_plan_id'];

    protected $casts = ['conversion' => 'array'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class, 'meal_plan_id');
    }

    public function nutrition(): BelongsTo
    {
        return $this->belongsTo(FoodNutrition::class, 'food_nutrition_id');
    }

    public function diaryEntries(): HasMany
    {
        return $this->hasMany(MealLogItem::class);
    }
}

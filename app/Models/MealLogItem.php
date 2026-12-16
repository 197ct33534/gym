<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MealLogItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'meal_log_id'];

    protected $casts = ['conversion' => 'array', 'ranges' => 'array', 'confirmed_at' => 'datetime'];

    public function recognition(): BelongsTo
    {
        return $this->belongsTo(Recognition::class);
    }

    public function plannedItem(): BelongsTo
    {
        return $this->belongsTo(MealPlanItem::class, 'meal_plan_item_id')->withTrashed();
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(MealLog::class, 'meal_log_id');
    }

    public function nutrition(): BelongsTo
    {
        return $this->belongsTo(FoodNutrition::class, 'food_nutrition_id');
    }
}

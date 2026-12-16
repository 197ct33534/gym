<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodNutrition extends Model
{
    protected $table = 'food_nutrition';

    protected $fillable = ['version', 'basis_qty', 'kcal', 'protein_g', 'carbs_g', 'fat_g', 'source_ref', 'verified_at'];

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class)->withTrashed();
    }
}

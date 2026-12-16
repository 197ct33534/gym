<?php

namespace App\Actions;

use App\Models\Food;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\User;
use App\Services\NutritionCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanMeals
{
    public function __construct(private NutritionCalculator $calculator) {}

    public function create(User $user, array $input): MealPlan
    {
        return DB::transaction(function () use ($user, $input) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $plan = $user->mealPlans()->withTrashed()->firstOrNew(['week_start' => $input['week_start']]);
            if ($plan->exists && ! $plan->trashed()) {
                throw ValidationException::withMessages(['week_start' => 'Tuần này đã có thực đơn.']);
            }
            $plan->title = $input['title'];
            $plan->timezone = $profile->timezone;
            if ($plan->trashed()) {
                $plan->restore();
            } else {
                $plan->save();
            }

            return $plan;
        });
    }

    public function save(User $user, int $id, array $data, ?int $itemId): MealPlanItem
    {
        return DB::transaction(function () use ($user, $id, $data, $itemId) {
            $plan = $user->mealPlans()->lockForUpdate()->findOrFail($id);
            $item = $itemId !== null ? $plan->items()->findOrFail($itemId) : $plan->items()->make();
            $cell = ['day_offset' => $data['day_offset'] ?? $item->day_offset, 'slot' => $data['slot'] ?? $item->slot];
            if ($plan->items()->where($cell)->when($itemId, fn ($q) => $q->whereKeyNot($itemId))->count() >= 30) {
                throw ValidationException::withMessages(['slot' => 'Mỗi bữa có tối đa 30 nguyên liệu.']);
            }
            if (isset($data['food_id']) && (int) $data['food_id'] !== ($item->conversion['food_id'] ?? null)) {
                $food = Food::visible($user)->with('nutrition')->find($data['food_id']);
                if (! $food?->nutrition) {
                    throw ValidationException::withMessages(['food_id' => 'Nguyên liệu không khả dụng.']);
                }
                $nutrition = $food->nutrition;
                $item->food_nutrition_id = $nutrition->id;
                $item->conversion = $food->only(['name', 'preparation', 'base_unit', 'serving_size', 'serving_label', 'density_g_ml', 'source']) + ['food_id' => $food->id, 'origin' => $food->user_id ? 'manual' : 'catalog'];
            } else {
                $nutrition = $item->nutrition;
            }
            $values = $this->calculator->calculate($nutrition, $item->conversion, $data['amount'] ?? $item->amount, $data['unit'] ?? $item->unit);
            $item->fill($cell + $values + ['recipe' => $data['recipe'] ?? $item->recipe]);
            // Keep the original link to the diary if the planned food or meal changes.
            if ($item->exists && $item->isDirty(['slot', 'day_offset', 'food_nutrition_id']) && $item->diaryEntries()->exists()) {
                $replacement = $item->replicate();
                $item->delete();
                $item = $replacement;
            }
            $item->save();

            return $item->refresh();
        });
    }
}

<?php

namespace App\Actions;

use App\Models\MealPlan;
use App\Models\User;
use App\Services\NutritionCalculator;
use Illuminate\Validation\ValidationException;

class CopyMeal
{
    public function __construct(private NutritionCalculator $calculator) {}

    // LogMeal holds the user's profile lock and verifies the request UUID before this call.
    public function snapshots(User $user, MealPlan $plan, array $data): array
    {
        $menu = $user->mealPlans()->lockForUpdate()->findOrFail($plan->id);
        $lines = $menu->items()->where('day_offset', $data['day_offset'])->where('slot', $data['slot'])
            ->with('nutrition')->withExists('diaryEntries')->lockForUpdate()->get()->keyBy('id');
        $result = [];
        foreach ($data['items'] as $input) {
            if ($input['skip'] ?? false) {
                continue;
            }
            $line = $lines->get((int) $input['item_id']);
            if (! $line || (isset($input['version_id']) && $input['version_id'] != $line->food_nutrition_id)) {
                throw ValidationException::withMessages(['items' => 'Nguyên liệu đã đổi hoặc không thuộc bữa này. Hãy kiểm tra lại.']);
            }
            if ($line->diary_entries_exists) {
                throw ValidationException::withMessages(['items' => 'Nguyên liệu đã được ghi. Vui lòng sửa từ nhật ký.']);
            }
            $result[] = [
                'meal_plan_item_id' => $line->id, 'food_nutrition_id' => $line->food_nutrition_id,
                'name' => $line->conversion['name'], 'conversion' => $line->conversion,
                'origin' => $line->conversion['origin'], 'confirmed_at' => now(),
            ] + $this->calculator->calculate($line->nutrition, $line->conversion, $input['amount'], $input['unit']);
        }
        if (! $result) {
            throw ValidationException::withMessages(['items' => 'Cần ít nhất một nguyên liệu đã ăn.']);
        }

        return $result;
    }
}

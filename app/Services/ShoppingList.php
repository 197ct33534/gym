<?php

namespace App\Services;

use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShoppingList
{
    public function rows(MealPlan $plan): array
    {
        $groups = $plan->items->groupBy(function (MealPlanItem $item) {
            $c = $item->conversion;

            return json_encode([$c['food_id'], $c['name'], $c['preparation']], JSON_THROW_ON_ERROR);
        });
        $rows = [];
        foreach ($groups as $identity => $items) {
            $hasGrams = $items->contains(fn ($item) => $item->conversion['base_unit'] === 'g');
            $totals = [];
            $c = $items->first()->conversion;
            foreach ($items as $item) {
                $conversion = $item->conversion;
                $unit = $conversion['base_unit'];
                $qty = BigDecimal::of($item->base_qty);
                if ($hasGrams && $unit === 'ml' && $conversion['density_g_ml']) {
                    $qty = $qty->multipliedBy($conversion['density_g_ml']);
                    $unit = 'g';
                }
                $totals[$unit] = ($totals[$unit] ?? BigDecimal::zero())->plus($qty);
            }
            foreach ($totals as $unit => $qty) {
                $amount = (string) $qty->stripTrailingZeros();
                $key = hash('sha256', $identity.'|'.$unit.'|'.$amount);
                $rows[] = ['key' => $key, 'food_id' => $c['food_id'], 'name' => $c['name'], 'preparation' => $c['preparation'],
                    'amount' => $amount, 'unit' => $unit, 'checked' => in_array($key, $plan->purchased ?? [], true)];
            }
        }

        return collect($rows)->sortBy('name')->values()->all();
    }

    public function check(User $user, int $id, string $key, bool $checked): void
    {
        DB::transaction(function () use ($user, $id, $key, $checked) {
            $plan = $user->mealPlans()->lockForUpdate()->findOrFail($id);
            $keys = array_column($this->rows($plan), 'key');
            if (! in_array($key, $keys, true)) {
                throw ValidationException::withMessages(['key' => 'Danh sách đã thay đổi. Mở lại danh sách để kiểm tra lượng mới.']);
            }
            $marked = array_diff(array_intersect($plan->purchased ?? [], $keys), [$key]);
            if ($checked) {
                $marked[] = $key;
            }
            $plan->purchased = array_values($marked);
            $plan->save();
        });
    }
}

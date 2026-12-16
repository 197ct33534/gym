<?php

namespace App\Queries;

use App\Models\MealLog;
use App\Models\MealPlan;
use App\Services\NutritionCalculator;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

class WeeklyMenu
{
    public function read(MealPlan $plan): array
    {
        $items = $plan->items()->withExists('diaryEntries')->get();
        $days = [];
        $filled = 0;
        foreach (range(0, 6) as $offset) {
            $rows = $items->where('day_offset', $offset);
            $meals = [];
            foreach (MealLog::SLOTS as $slot => $label) {
                $lines = $rows->where('slot', $slot)->values();
                if ($lines->isNotEmpty()) {
                    $filled++;
                }
                $meals[$slot] = ['label' => $label, 'totals' => $this->sum($lines), 'items' => $lines];
            }
            $days[] = ['date' => $plan->dateFor($offset), 'meals' => $meals, 'totals' => $this->sum($rows)];
        }

        return ['plan' => $plan, 'days' => $days, 'filled' => $filled, 'totals' => $this->sum($items)];
    }

    private function sum(Collection $rows): array
    {
        $sum = [];
        foreach (NutritionCalculator::METRICS as $key) {
            $value = BigDecimal::zero();
            foreach ($rows as $item) {
                $value = $value->plus($item->$key);
            }
            $sum[$key] = $value->toFloat();
        }

        return $sum;
    }
}

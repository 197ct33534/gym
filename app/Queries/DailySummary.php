<?php

namespace App\Queries;

use App\Models\DailyGoal;
use App\Models\MealLog;
use App\Models\User;
use App\Services\NutritionCalculator;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;

class DailySummary
{
    public function read(User $user, string $date, ?Collection $meals = null): array
    {
        $meals ??= $user->meals()->where('logged_on', $date)->with('items')->get()->keyBy('slot');
        $goal = DailyGoal::forDate($user, $date);
        $lines = $meals->flatMap(fn ($meal) => $meal->items);
        $slots = [];
        foreach (MealLog::SLOTS as $slot => $name) {
            $items = $meals->get($slot)?->items ?? collect();
            $slots[$slot] = ['name' => $name, 'items' => $items->pluck('name'), 'totals' => $this->sum($items)];
        }
        $totals = $this->sum($lines);
        $remaining = $targets = $within = [];
        foreach (['kcal' => 'kcal', 'protein_g' => 'protein', 'carbs_g' => 'carbs', 'fat_g' => 'fat'] as $key => $field) {
            $target = $goal?->{$field.'_target'};
            $targets[$key] = $target === null ? null : (float) $target;
            $remaining[$key] = $target === null ? null : BigDecimal::of($target)->minus($totals[$key])->toFloat();
            if (in_array($key, ['kcal', 'protein_g'])) {
                $within[$key] = $goal && $lines->isNotEmpty() ? $totals[$key] >= $goal->{$field.'_min'} && $totals[$key] <= $goal->{$field.'_max'} : null;
            }
        }
        $hasEntries = $lines->isNotEmpty();
        $estimated = $lines->contains('origin', 'ai_estimate');

        return compact('date', 'goal', 'slots', 'totals', 'targets', 'remaining', 'within', 'hasEntries', 'estimated');
    }

    private function sum(Collection $items): array
    {
        $result = [];
        foreach (NutritionCalculator::METRICS as $metric) {
            $sum = BigDecimal::zero();
            foreach ($items as $item) {
                $sum = $sum->plus($item->$metric);
            }
            $result[$metric] = $sum->toFloat();
        }

        return $result;
    }
}

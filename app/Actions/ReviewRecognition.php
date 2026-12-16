<?php

namespace App\Actions;

use App\Models\Food;
use App\Models\User;
use App\Services\NutritionCalculator;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewRecognition
{
    public function __construct(private NutritionCalculator $calculator) {}

    public function handle(User $user, int $id, array $input): void
    {
        DB::transaction(function () use ($user, $id, $input) {
            $d = $user->recognitions()->lockForUpdate()->findOrFail($id);
            abort_if($d->expired(), 410);
            abort_unless(in_array($d->status, ['needs_input', 'ready']) && $d->revision === (int) $input['revision'], 409);
            $foods = Food::visible($user)->with('nutrition')->whereIn('id', array_column($input['items'], 'food_id'))->get()->keyBy('id');
            $items = $totals = [];
            foreach ($input['items'] as $row) {
                $food = $foods->get($row['food_id']);
                if (! $food) {
                    throw ValidationException::withMessages(['items' => 'Món không khả dụng.']);
                }
                $conversion = $food->only(['base_unit', 'serving_size', 'serving_label', 'density_g_ml', 'source', 'preparation']);
                $calc = fn ($key) => $this->calculator->calculate($food->nutrition, $conversion, $row[$key], $row['unit']);
                $ranges = [];
                foreach (['min', 'max', 'amount'] as $key) {
                    $values = $calc($key);
                    foreach (NutritionCalculator::METRICS as $metric) {
                        $totals[$metric][$key] = (string) BigDecimal::of($totals[$metric][$key] ?? 0)->plus($values[$metric]);
                        if ($key !== 'amount') {
                            $ranges[$metric][$key] = $values[$metric];
                        }
                    }
                }
                $items[] = $values + ['ranges' => $ranges, 'conversion' => $conversion, 'name' => $food->name, 'food_nutrition_id' => $food->nutrition->id];
            }
            $d->answers = $input + compact('totals') + ['snapshots' => $items];
            $d->status = 'ready';
            $d->revision++;
            $d->save();
        });
    }
}

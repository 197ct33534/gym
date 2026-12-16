<?php

namespace App\Services;

use App\Models\FoodNutrition;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

class NutritionCalculator
{
    public const METRICS = ['kcal', 'protein_g', 'carbs_g', 'fat_g'];

    public function calculate(FoodNutrition $nutrition, array $conversion, string $amount, string $unit): array
    {
        $qty = BigRational::of($amount);
        if (! $qty->isPositive() || ! in_array($unit, ['g', 'ml', 'serving'], true)) {
            throw ValidationException::withMessages(['amount' => 'Lượng hoặc đơn vị không hợp lệ.']);
        }
        if ($unit === 'serving') {
            $qty = $qty->multipliedBy($conversion['serving_size']);
        } elseif ($unit !== $conversion['base_unit']) {
            $density = $conversion['density_g_ml'] ?? null;
            if (! $density) {
                throw ValidationException::withMessages(['unit' => 'Chưa có mật độ để đổi g và ml. Hãy chọn đơn vị gốc hoặc suất.']);
            }
            $qty = $unit === 'ml' ? $qty->multipliedBy($density) : $qty->dividedBy($density);
        }
        $base = $qty->toScale(6, RoundingMode::HALF_UP);
        if (! $base->isPositive() || $base->isGreaterThanOrEqualTo(100000000)) {
            throw ValidationException::withMessages(['amount' => 'Lượng sau quy đổi nằm ngoài giới hạn.']);
        }
        $result = ['amount' => $amount, 'unit' => $unit, 'base_qty' => (string) $base];
        foreach (self::METRICS as $metric) {
            $value = $qty->multipliedBy($nutrition->$metric)->dividedBy($nutrition->basis_qty)->toScale(3, RoundingMode::HALF_UP);
            if ($value->isGreaterThanOrEqualTo(1000000000)) {
                throw ValidationException::withMessages(['amount' => 'Lượng dinh dưỡng vượt giới hạn.']);
            }
            $result[$metric] = (string) $value;
        }

        return $result;
    }
}

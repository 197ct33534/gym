<?php

namespace Tests\Unit;

use App\Models\FoodNutrition;
use App\Services\NutritionCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NutritionCalculatorTest extends TestCase
{
    public function test_servings_mass_volume_and_rounding(): void
    {
        $calculator = new NutritionCalculator;
        $nutrition = new FoodNutrition(['basis_qty' => 100, 'kcal' => 100, 'protein_g' => 1, 'carbs_g' => 2, 'fat_g' => 3]);
        $units = ['base_unit' => 'g', 'serving_size' => 75, 'density_g_ml' => '1.2'];
        foreach ([['2', 'serving'], ['150', 'g'], ['125', 'ml']] as [$amount,$unit]) {
            $line = $calculator->calculate($nutrition, $units, $amount, $unit);
            $this->assertSame('150.000', $line['kcal']);
            $this->assertSame('1.500', $line['protein_g']);
        }
        $units['base_unit'] = 'ml';
        $this->assertSame('0.833', $calculator->calculate($nutrition, $units, '1', 'g')['kcal']);
        unset($units['density_g_ml']);
        $this->expectException(ValidationException::class);
        $calculator->calculate($nutrition, $units, '1', 'g');
    }
}

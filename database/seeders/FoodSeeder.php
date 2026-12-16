<?php

namespace Database\Seeders;

use App\Models\Food;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FoodSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(__DIR__.'/usda.json'), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($rows) {
            foreach ($rows as $id => $values) {
                $food = Food::firstOrCreate(['fdc_id' => $id], array_intersect_key($values, array_flip(['name', 'preparation'])) + [
                    'base_unit' => 'g', 'serving_size' => 100, 'serving_label' => 'Phần 100 g',
                    'source' => 'USDA SR Legacy · FDC '.$id,
                ]);
                $food->versions()->firstOrCreate(['version' => 1], array_diff_key($values, array_flip(['name', 'preparation'])) + [
                    'basis_qty' => 100, 'source_ref' => "https://fdc.nal.usda.gov/food-details/$id/nutrients",
                ]);
            }
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('workouts.exercises') as $code => [$name,$group]) {
            Exercise::firstOrCreate(['code' => $code], ['name' => $name, 'muscle_group' => $group]);
        }
    }
}

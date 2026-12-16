<?php

namespace App\Support;

final class NutritionDisplay
{
    public static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}

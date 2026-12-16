<?php

namespace App\Services;

class BodyUnits
{
    public function __construct(private bool $imperial) {}

    public function unit(string $unit): string
    {
        return $this->imperial ? (['kg' => 'lb', 'cm' => 'in'][$unit] ?? $unit) : $unit;
    }

    public function value($number, string $unit)
    {
        if (! $this->imperial || $number === null) {
            return $number;
        }

        return match ($unit) {
            'kg' => round($number / 0.45359237, 2),'cm' => round($number / 2.54, 2),default => $number
        };
    }

    public function points(array $points, string $unit): array
    {
        return array_map(fn ($point) => ['x' => $point['x'], 'y' => $this->value($point['y'], $unit)], $points);
    }
}

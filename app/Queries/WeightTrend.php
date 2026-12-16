<?php

namespace App\Queries;

use App\Models\User;
use Carbon\CarbonImmutable;

class WeightTrend
{
    public function progress(User $user, string $date): array
    {
        $weight = $user->weights()->where('logged_on', '<=', $date)->orderByDesc('logged_on')->first();
        $waist = $user->measurements()->where('logged_on', '<=', $date)->orderByDesc('logged_on')->first();
        $initial = (float) $user->profile->initial_kg;
        $target = (float) $user->profile->target_kg;
        $lost = $weight ? round($initial - $weight->kg, 2) : null;
        $percentage = $weight && $initial > $target ? round(100 * $lost / ($initial - $target), 2) : null;

        return [
            'initial_kg' => $initial, 'target_kg' => $target,
            'kg' => $weight ? (float) $weight->kg : null, 'weight_date' => $weight?->logged_on,
            'waist_cm' => $waist ? (float) $waist->waist_cm : null, 'waist_date' => $waist?->logged_on,
            'lost_kg' => $lost, 'percent' => $percentage,
        ];
    }

    public function range(User $user, string $end, int $days): array
    {
        $start = CarbonImmutable::parse($end, 'UTC')->subDays($days - 1);
        $bounds = [$start->toDateString(), $end];
        $series = [];
        $history = [];
        foreach (['weights' => 'kg', 'measurements' => 'waist_cm'] as $relation => $field) {
            $records = $user->$relation()->whereBetween('logged_on', $bounds)->orderBy('logged_on')->get()->keyBy('logged_on');
            $points = [];
            for ($i = 0; $i < $days; $i++) {
                $date = $start->addDays($i)->toDateString();
                $row = $records->get($date);
                $points[] = ['x' => $date, 'y' => $row ? (float) $row->$field : null];
                if ($row) {
                    $history[$date][$relation] = $row;
                }
            }
            $series[$field] = [
                'points' => $points,
                'count' => $records->count(),
                'change' => $records->count() >= 2 ? round($records->last()->$field - $records->first()->$field, 2) : null,
            ];
        }
        krsort($history);

        return compact('series', 'history', 'bounds');
    }
}

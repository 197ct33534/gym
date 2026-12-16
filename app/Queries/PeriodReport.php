<?php

namespace App\Queries;

use App\Models\User;
use App\Services\NutritionCalculator;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class PeriodReport
{
    public const METRICS = [
        'kcal' => ['Năng lượng', 'kcal'], 'protein_g' => ['Protein', 'g'], 'carbs_g' => ['Carb', 'g'], 'fat_g' => ['Chất béo', 'g'],
        'water_ml' => ['Nước', 'ml'], 'sleep_minutes' => ['Ngủ', 'phút'], 'active_minutes' => ['Vận động', 'phút'],
        'kg' => ['Cân nặng', 'kg'], 'waist_cm' => ['Vòng bụng', 'cm'],
    ];

    public function read(User $user, string $period, string $date): array
    {
        // Calendar dates are already local. UTC arithmetic avoids DST shifts.
        $anchor = CarbonImmutable::parse($date, 'UTC');
        $today = CarbonImmutable::parse(now($user->profile->timezone)->toDateString(), 'UTC');
        $week = $period === 'week';
        $start = $week ? $anchor->startOfWeek(1) : $anchor->startOfMonth();
        $next = $week ? $start->addWeek() : $start->addMonth();
        $prior = $week ? $start->subWeek() : $start->subMonth();
        $last = $next->subDay();
        $end = $last->min($today);
        $partial = $end->lt($last);
        $previousEnd = $start->subDay();
        if ($partial) {
            $previousEnd = $previousEnd->min($prior->addDays((int) $start->diffInDays($end)));
        }
        $reports = [
            'current' => $this->summarize($user, $start, $end),
            'previous' => $this->summarize($user, $prior, $previousEnd),
        ];
        $differences = [];
        foreach (self::METRICS as $key => $meta) {
            $measure = in_array($key, ['kg', 'waist_cm']) ? 'change' : 'average';
            $current = $reports['current']['metrics'][$key][$measure];
            $previous = $reports['previous']['metrics'][$key][$measure];
            $differences[$key] = $current === null || $previous === null ? null : round($current - $previous, 3);
        }

        return $reports + ['period' => $period, 'date' => $date, 'partial' => $partial, 'differences' => $differences,
            'next' => $next->lte($today) ? $next->toDateString() : null, 'today' => $today->toDateString()];
    }

    private function summarize(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $range = [$start->toDateString(), $end->toDateString()];
        $meals = $user->meals()->whereBetween('logged_on', $range)->with('items')->get()->groupBy('logged_on');
        $water = $user->water()->whereBetween('logged_on', $range)->groupBy('logged_on')->selectRaw('logged_on, SUM(volume_ml) as total')->pluck('total', 'logged_on');
        $habits = $user->habits()->whereBetween('logged_on', $range)->get()->keyBy('logged_on');
        $weights = $user->weights()->whereBetween('logged_on', $range)->pluck('kg', 'logged_on');
        $waist = $user->measurements()->whereBetween('logged_on', $range)->pluck('waist_cm', 'logged_on');
        $workouts = $user->workouts()->completed()->whereBetween('logged_on', $range)->get(['id', 'logged_on'])->countBy('logged_on');
        $initial = $user->goals()->where('effective_on', '<', $range[0])->orderByDesc('effective_on')->orderByDesc('revision')->first();
        $changes = $user->goals()->whereBetween('effective_on', $range)->orderBy('revision')->get()->keyBy('effective_on');
        $days = collect();
        $goal = $initial;
        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $date = $cursor->toDateString();
            $goal = $changes->get($date, $goal);
            $lines = $meals->get($date, collect())->flatMap(fn ($meal) => $meal->items);
            $values = [
                'water_ml' => $water->has($date) ? (int) $water[$date] : null,
                'sleep_minutes' => $habits->get($date)?->sleep_minutes,
                'active_minutes' => $habits->get($date)?->active_minutes,
                'kg' => $weights->has($date) ? (float) $weights[$date] : null,
                'waist_cm' => $waist->has($date) ? (float) $waist[$date] : null,
            ];
            foreach (NutritionCalculator::METRICS as $metric) {
                $values[$metric] = $lines->isEmpty() ? null : $this->total($lines->pluck($metric))->toFloat();
            }
            $targets = [];
            $met = [];
            foreach (['kcal' => 'kcal', 'protein_g' => 'protein'] as $key => $prefix) {
                if (! $goal) {
                    continue;
                }
                $low = (float) $goal->{$prefix.'_min'};
                $high = (float) $goal->{$prefix.'_max'};
                $targets[$key] = [$low, $high];
                if ($values[$key] !== null) {
                    $met[$key] = $values[$key] >= $low && $values[$key] <= $high;
                }
            }
            foreach (['water_ml', 'sleep_minutes', 'active_minutes'] as $key) {
                if ($goal?->$key === null) {
                    continue;
                }
                $targets[$key] = [$goal->$key];
                if ($values[$key] !== null) {
                    $met[$key] = $values[$key] >= $goal->$key;
                }
            }
            foreach (['carbs_g' => 'carbs_target', 'fat_g' => 'fat_target'] as $key => $field) {
                if ($goal?->$field !== null) {
                    $targets[$key] = [(float) $goal->$field];
                }
            }
            $days->push(['date' => $date, 'values' => $values, 'workouts' => $workouts->get($date, 0),
                'targets' => $targets, 'met' => $met, 'estimated' => $lines->contains('origin', 'ai_estimate')]);
        }
        $metrics = [];
        foreach (self::METRICS as $key => $meta) {
            $samples = $days->pluck('values.'.$key)->filter(fn ($value) => $value !== null);
            $evaluated = $days->pluck('met.'.$key)->filter(fn ($value) => $value !== null);
            $count = $samples->count();
            $sum = $this->total($samples);
            $body = in_array($key, ['kg', 'waist_cm']);
            $metrics[$key] = [
                'days' => $count, 'total' => ! $body && $count ? $sum->toFloat() : null,
                'average' => $count ? $sum->dividedBy($count, 3, RoundingMode::HALF_UP)->toFloat() : null,
                'first' => $samples->first(), 'last' => $samples->last(),
                'change' => $count >= 2 ? round($samples->last() - $samples->first(), 3) : null,
                'evaluated' => $evaluated->count(), 'met' => $evaluated->filter()->count(),
            ];
        }

        return ['from' => $range[0], 'to' => $range[1], 'length' => $days->count(), 'metrics' => $metrics, 'days' => $days,
            'sessions' => $workouts->sum(), 'training_days' => $workouts->count(), 'estimated' => $days->contains('estimated', true)];
    }

    private function total(Collection $values): BigDecimal
    {
        $sum = BigDecimal::zero();
        foreach ($values as $value) {
            $sum = $sum->plus($value);
        }

        return $sum;
    }
}

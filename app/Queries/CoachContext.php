<?php

namespace App\Queries;

use App\Models\Food;
use App\Models\User;
use Carbon\CarbonImmutable;

class CoachContext
{
    public function __construct(private DailySummary $summary) {}

    public function read(User $user, string $date): array
    {
        $day = CarbonImmutable::parse($date);
        $meals = $user->meals()->where('logged_on', $date)->with('items')->get()->keyBy('slot');
        $s = $this->summary->read($user, $date, $meals);
        $foodList = Food::visible($user)->whereNotNull('source')->whereHas('nutrition')->with('nutrition')->orderBy('id')->limit(40)->get();
        $catalog = $foodList->map(fn ($f) => ['ref' => $f->id, 'name' => $f->name, 'preparation' => $f->preparation, 'unit' => $f->base_unit] + $f->nutrition->only(['basis_qty', 'kcal', 'protein_g', 'carbs_g', 'fat_g']))->all();
        $recent = $user->workouts()->completed()->whereBetween('logged_on', [$day->subDays(6)->toDateString(), $date])->withCount('sets')->latest('logged_on')->limit(7)->get()->map->only(['logged_on', 'sets_count'])->all();
        $plans = $user->workoutPlans()->active($date)->where('weekday', $day->isoWeekday())->with('lines.exercise')->get()->map(function ($plan) {
            $lines = $plan->lines->map(fn ($line) => $line->exercise->name." · {$line->sets} × {$line->reps} · nghỉ {$line->rest_seconds} giây");

            return $plan->title."\n".$lines->implode("\n");
        })->all();

        return ['date' => $date, 'profile' => $user->profile->only(['activity_level', 'sessions_per_week', 'meals_per_day']),
            'targets' => $s['targets'], 'remaining' => $s['hasEntries'] ? $s['remaining'] : null, 'logged' => $s['hasEntries'] ? $s['totals'] : null,
            'estimates' => $meals->flatMap(fn ($m) => $m->items->where('origin', 'ai_estimate')->map(fn ($i) => ['slot' => $m->slot] + $i->only(['kcal', 'protein_g', 'carbs_g', 'fat_g', 'ranges'])))->values()->all(),
            'recent' => $recent, 'plans' => $plans, 'catalog' => $catalog];
    }
}

<?php

namespace App\Http\Controllers;

use App\Queries\PeriodReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __invoke(Request $request, PeriodReport $query)
    {
        $user = $request->user();
        if (! $user->profile) {
            return $request->is('api/*') ? response()->json(['message' => 'Cần hoàn tất hồ sơ.'], 409) : redirect('/profile');
        }
        $today = now($user->profile->timezone)->toDateString();
        $options = $request->validate(['metric' => ['sometimes', Rule::in(array_keys(PeriodReport::METRICS))], 'period' => 'sometimes|in:week,month', 'date' => 'sometimes|date_format:Y-m-d|after_or_equal:1001-01-01|before_or_equal:'.$today]);
        $report = $query->read($user, $options['period'] ?? 'week', $options['date'] ?? $today);

        if ($request->is('api/*')) {
            return response()->json(['data' => $report]);
        }
        $available = collect($report['current']['metrics'])->filter(fn ($metric) => $metric['days'] > 0);
        $metric = $options['metric'] ?? $available->keys()->first() ?? 'kcal';
        $points = $report['current']['days']->map(fn ($day) => ['x' => $day['date'], 'y' => $day['values'][$metric]]);

        return view('reports', $report + ['labels' => PeriodReport::METRICS, 'metric' => $metric, 'points' => $points]);
    }
}

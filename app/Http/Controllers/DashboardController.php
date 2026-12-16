<?php

namespace App\Http\Controllers;

use App\Queries\DailySummary;
use App\Queries\HabitDay;
use App\Queries\TrainingDay;
use App\Queries\TrainingMatrix;
use App\Queries\WeightTrend;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DailySummary $summary, WeightTrend $trend, TrainingDay $training, HabitDay $habits)
    {
        $user = $request->user();
        if (! $user->profile) {
            return $request->is('api/*') ? response()->json(['message' => 'Cần hồ sơ.'], 409) : redirect('/profile');
        }
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d'])['date'] ?? now($user->profile->timezone)->toDateString();
        $data = $summary->read($user, $date);
        $data['habits'] = $habits->read($user, $date, $data['goal']);
        $data['training'] = $training->read($user, $date);
        $data['progress'] = $trend->progress($user, $date);
        $data['today'] = now($user->profile->timezone)->toDateString();

        if ($request->is('api/*')) {
            return response()->json(['data' => $data]);
        }
        $data['matrix'] = app(TrainingMatrix::class)->read($user, $date);

        return view('dashboard', $data);
    }
}

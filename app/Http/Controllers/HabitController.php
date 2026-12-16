<?php

namespace App\Http\Controllers;

use App\Actions\RecordHabits;
use App\Http\Requests\HabitRequest;
use App\Models\DailyGoal;
use App\Queries\HabitDay;
use App\Queries\TrainingDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function page(Request $request, HabitDay $habits, TrainingDay $training)
    {
        $user = $request->user();
        if (! $user->profile) {
            return redirect('/profile');
        }
        $now = now($user->profile->timezone);
        $today = $now->toDateString();
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today])['date'] ?? $today;

        return view('habits', [
            'today' => $today, 'date' => $date, 'time' => $now->format('H:i'),
            'summary' => $habits->read($user, $date, DailyGoal::forDate($user, $date)),
            'training' => $training->read($user, $date),
            'entries' => $user->water()->where('logged_on', $date)->orderByDesc('drank_at')->latest('id')->get(),
            'record' => $user->habits()->where('logged_on', $date)->first(),
        ]);
    }

    public function index(HabitRequest $request, string $kind)
    {
        $user = $request->user();
        $date = $request->validated('date');
        $to = $date ?? $request->validated('to', now($user->profile->timezone)->toDateString());
        $from = $date ?? $request->validated('from', CarbonImmutable::parse($to)->subDays(29)->toDateString());

        return $user->$kind()->whereBetween('logged_on', [$from, $to])->orderByDesc('logged_on')->latest('id')->paginate(100)->withQueryString();
    }

    public function show(HabitRequest $request, string $kind, int $id)
    {
        return response()->json(['data' => $request->user()->$kind()->findOrFail($id)]);
    }

    public function save(HabitRequest $request, RecordHabits $action, string $kind, ?int $id = null)
    {
        $row = $action->$kind($request->user(), $request->validated(), $id);
        if ($request->is('api/*')) {
            return response()->json(['data' => $row->refresh()], $row->wasRecentlyCreated ? 201 : 200);
        }

        return redirect('/habits?date='.$row->logged_on)->with('status', 'Đã lưu thói quen.');
    }

    public function destroy(HabitRequest $request, string $kind, int $id)
    {
        $row = $request->user()->$kind()->findOrFail($id);
        $row->delete();

        return $request->is('api/*') ? response()->noContent() : redirect('/habits?date='.$row->logged_on)->with('status', 'Đã xóa bản ghi.');
    }
}

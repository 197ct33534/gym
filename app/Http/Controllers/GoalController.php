<?php

namespace App\Http\Controllers;

use App\Actions\SetGoals;
use App\Http\Requests\GoalRequest;
use App\Models\DailyGoal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $api = $request->is('api/*') || $request->expectsJson();
        if (! $user->profile) {
            return $api ? response()->json(['message' => 'Cần hoàn tất hồ sơ.'], 409) : redirect()->route('profile.edit');
        }
        $today = now($user->profile->timezone)->toDateString();
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d'])['date'] ?? $today;
        $current = DailyGoal::forDate($user, $date);
        $history = $user->goals()->orderByDesc('effective_on')->orderByDesc('revision')->paginate(10)->withQueryString();
        if ($api) {
            return response()->json(['data' => $history->items(), 'meta' => ['date' => $date, 'current' => $current, 'page' => $history->currentPage(), 'total' => $history->total()]]);
        }
        $values = $current?->toArray() ?? config('onboarding.goals');

        return view('profile.goals', compact('current', 'history', 'values', 'today', 'date'));
    }

    public function store(GoalRequest $request, SetGoals $action): JsonResponse|RedirectResponse
    {
        $goal = $action->handle($request->user(), $request->validated());
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['data' => $goal->refresh()], 201);
        }

        return redirect()->route('goals.index', ['date' => $goal->effective_on])->with('status', 'Đã lưu phiên bản '.$goal->revision.' cho ngày '.$goal->effective_on.'.');
    }
}

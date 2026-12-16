<?php

namespace App\Http\Controllers;

use App\Actions\WorkoutSchedule;
use App\Http\Requests\WorkoutPlanRequest;
use App\Models\Exercise;
use Illuminate\Http\Request;

class WorkoutPlanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->profile) {
            return $request->is('api/*') ? response()->json(['message' => 'Cần hồ sơ.'], 409) : redirect('/profile');
        }
        $plans = $user->workoutPlans()->active(now($user->profile->timezone)->toDateString())->with('lines.exercise')->orderBy('weekday')->get()->keyBy('weekday');
        if ($request->is('api/*')) {
            return response()->json(['data' => $plans->values()]);
        }
        $today = now($user->profile->timezone)->isoWeekday();

        $active = $user->workouts()->whereNull('finished_at')->first();

        return view('workouts.calendar', compact('plans', 'today', 'active'));
    }

    public function form(Request $request, ?int $id = null)
    {
        if (! $request->user()->profile) {
            return redirect('/profile');
        }
        $plan = $id ? $request->user()->workoutPlans()->whereNull('valid_until')->with('lines')->findOrFail($id) : null;
        $exercises = Exercise::visible($request->user())->orderBy('name')->get();

        return view('workouts.plan', compact('plan', 'exercises'));
    }

    public function show(Request $request, int $id)
    {
        return response()->json(['data' => $request->user()->workoutPlans()->with('lines.exercise')->findOrFail($id)]);
    }

    public function template(Request $request, WorkoutSchedule $action)
    {
        $action->template($request->user());

        return redirect('/workout-plans')->with('status', 'Đã tạo lịch 5 buổi. Hãy điều chỉnh trước khi tập.');
    }

    public function save(WorkoutPlanRequest $request, WorkoutSchedule $action, ?int $id = null)
    {
        $plan = $action->save($request->user(), $request->validated(), $id);

        return $request->is('api/*') ? response()->json(['data' => $plan], $id ? 200 : 201) : redirect('/workout-plans')->with('status', 'Đã cập nhật lịch tuần.');
    }

    public function destroy(Request $request, WorkoutSchedule $action, int $id)
    {
        $action->save($request->user(), null, $id);

        return $request->is('api/*') ? response()->noContent() : redirect('/workout-plans')->with('status', 'Đã chuyển thành ngày nghỉ.');
    }
}

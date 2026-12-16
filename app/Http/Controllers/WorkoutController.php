<?php

namespace App\Http\Controllers;

use App\Actions\FinishWorkout;
use App\Actions\WorkoutSession;
use App\Http\Requests\StartWorkoutRequest;
use App\Http\Requests\WorkoutSetRequest;
use App\Queries\PreviousSets;
use Illuminate\Http\Request;

class WorkoutController extends Controller
{
    public function index(Request $request)
    {
        $range = $request->validate(['from' => 'sometimes|date_format:Y-m-d', 'to' => 'sometimes|date_format:Y-m-d']);
        $logs = $request->user()->workouts()->withCount('sets')
            ->when(isset($range['from']), fn ($q) => $q->where('logged_on', '>=', $range['from']))
            ->when(isset($range['to']), fn ($q) => $q->where('logged_on', '<=', $range['to']))
            ->latest('id')->paginate(15)->withQueryString();

        return $request->is('api/*') ? $logs : view('workouts.history', compact('logs'));
    }

    public function start(StartWorkoutRequest $request, WorkoutSession $action)
    {
        $log = $action->start($request->user(), $request->integer('workout_plan_id'));

        return $request->is('api/*') ? response()->json(['data' => $log], $log->wasRecentlyCreated ? 201 : 200) : redirect('/workouts/'.$log->id);
    }

    public function show(Request $request, int $id)
    {
        $log = $request->user()->workouts()->with('sets')->findOrFail($id);

        if ($request->is('api/*')) {
            return response()->json(['data' => $log]);
        }
        $previous = app(PreviousSets::class)->forSession($request->user(), $log);

        return view('workouts.session', compact('log', 'previous'));
    }

    public function sets(Request $request, int $id)
    {
        return response()->json(['data' => $request->user()->workouts()->findOrFail($id)->sets()->get()]);
    }

    public function record(WorkoutSetRequest $request, WorkoutSession $action, int $id, ?int $setId = null)
    {
        $set = $action->record($request->user(), $id, $request->validated(), $setId);

        return $request->is('api/*') ? response()->json(['data' => $set], $setId ? 200 : 201) : redirect('/workouts/'.$id.'#line-'.$set->position)->with('status', 'Đã lưu hiệp.');
    }

    public function finish(Request $request, FinishWorkout $action, int $id)
    {
        $log = $action->handle($request->user(), $id);

        return $request->is('api/*') ? response()->json(['data' => $log]) : redirect('/workouts/'.$id)->with('status', 'Đã hoàn tất buổi tập.');
    }

    public function remove(Request $request, WorkoutSession $action, int $id, ?int $setId = null)
    {
        $action->remove($request->user(), $id, $setId);
        if ($request->is('api/*')) {
            return response()->noContent();
        }

        return redirect($setId ? '/workouts/'.$id : '/workout-plans')->with('status', $setId ? 'Đã xóa hiệp.' : 'Đã xóa buổi tập.');
    }
}

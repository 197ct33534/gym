<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExerciseRequest;
use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExerciseController extends Controller
{
    public function index(Request $request)
    {
        $list = Exercise::visible($request->user())->orderBy('name')->get();

        return $request->is('api/*') ? response()->json(['data' => $list]) : view('workouts.library', compact('list'));
    }

    public function show(Request $request, int $id)
    {
        return response()->json(['data' => Exercise::visible($request->user())->findOrFail($id)]);
    }

    public function save(ExerciseRequest $request, ?int $id = null)
    {
        $exercise = $id ? $request->user()->exercises()->findOrFail($id) : $request->user()->exercises()->make();
        $exercise->fill($request->validated())->save();

        return $request->is('api/*') ? response()->json(['data' => $exercise], $id ? 200 : 201) : redirect('/exercises')->with('status', 'Đã lưu bài tập.');
    }

    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $id) {
            $user->profile()->lockForUpdate()->first();
            $exercise = $user->exercises()->findOrFail($id);
            if ($user->workoutPlans()->whereNull('valid_until')->whereHas('lines', fn ($q) => $q->where('exercise_id', $id))->exists()) {
                throw ValidationException::withMessages(['exercise' => 'Hãy bỏ bài khỏi lịch đang dùng trước khi xóa.']);
            }
            $exercise->delete();
        });

        return $request->is('api/*') ? response()->noContent() : redirect('/exercises')->with('status', 'Đã xóa bài tập.');
    }
}

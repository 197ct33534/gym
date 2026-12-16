<?php

namespace App\Http\Controllers;

use App\Actions\LogMeal;
use App\Http\Requests\ItemRequest;
use App\Http\Requests\MealRequest;
use App\Models\MealLog;
use App\Models\MealLogItem;
use App\Queries\DailySummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DiaryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->profile) {
            return $request->is('api/*') ? response()->json(['message' => 'Cần hồ sơ.'], 409) : redirect('/profile');
        }
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d'])['date'] ?? now($user->profile->timezone)->toDateString();
        $meals = $user->meals()->where('logged_on', $date)->with('items')->get()->keyBy('slot');
        if ($request->is('api/*')) {
            return response()->json(['data' => $meals->values(), 'meta' => ['date' => $date]]);
        }

        $summary = app(DailySummary::class)->read($user, $date, $meals);

        return view('diary.index', compact('date', 'meals', 'summary'));
    }

    public function store(MealRequest $request, LogMeal $action, ?MealLog $meal = null)
    {
        $meal = $action->handle($request->user(), $request->validated());

        return $request->is('api/*') ? response()->json(['data' => $meal->load('items')], 201) : $this->back($meal);
    }

    public function change(ItemRequest $request, MealLogItem $item, LogMeal $action)
    {
        $action->change($request->user(), $item, $request->validated());

        return $request->is('api/*') ? response()->json(['data' => $item->fresh()]) : $this->back($item->meal);
    }

    public function destroy(Request $request, MealLogItem $item)
    {
        Gate::authorize('update', $item->meal);
        $item->delete();

        return $request->is('api/*') ? response()->noContent() : $this->back($item->meal);
    }

    public function photo(MealLog $meal)
    {
        Gate::authorize('view', $meal);
        abort_unless($meal->photo_path && Storage::disk('local')->exists($meal->photo_path), 404);

        return Storage::disk('local')->response($meal->photo_path, 'meal.jpg', ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function removePhoto(Request $request, MealLog $meal)
    {
        Gate::authorize('update', $meal);
        $path = DB::transaction(function () use ($meal) {
            $row = MealLog::lockForUpdate()->findOrFail($meal->id);
            $path = $row->photo_path;
            $row->photo_path = null;
            $row->save();

            return $path;
        });
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return $request->is('api/*') ? response()->noContent() : $this->back($meal);
    }

    private function back(MealLog $meal)
    {
        return redirect('/diary?date='.$meal->logged_on.'#'.$meal->slot)->with('status', 'Đã cập nhật nhật ký.');
    }
}

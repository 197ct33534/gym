<?php

namespace App\Http\Controllers;

use App\Actions\PlanMeals;
use App\Http\Requests\MealPlanRequest;
use App\Queries\WeeklyMenu;
use Illuminate\Http\Request;

class MealPlanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user->profile) {
            return $request->is('api/*') ? response()->json(['message' => 'Cần hoàn tất hồ sơ.'], 409) : redirect('/profile');
        }
        $plans = $user->mealPlans()->withCount('items')->orderByDesc('week_start')->paginate(12);
        if ($request->is('api/*')) {
            return $plans;
        }
        $monday = now($user->profile->timezone)->startOfWeek(1)->toDateString();
        $current = $user->mealPlans()->where('week_start', $monday)->first();

        return view('plans.index', compact('plans', 'monday', 'current'));
    }

    public function show(Request $request, WeeklyMenu $menu, int $plan)
    {
        $data = $menu->read($request->user()->mealPlans()->findOrFail($plan));
        if ($request->is('api/*')) {
            return response()->json(['data' => $data]);
        }
        $data['today'] = now($request->user()->profile->timezone)->toDateString();

        return view('plans.show', $data);
    }

    public function save(MealPlanRequest $request, PlanMeals $action, ?int $plan = null)
    {
        $user = $request->user();
        if ($plan === null) {
            $row = $action->create($user, $request->validated());
        } else {
            $row = $user->mealPlans()->findOrFail($plan);
            $row->update(['title' => $request->validated('title')]);
        }

        return $request->is('api/*') ? response()->json(['data' => $row], $plan ? 200 : 201) : redirect('/meal-plans/'.$row->id)->with('status', 'Đã lưu thực đơn.');
    }

    public function destroy(Request $request, int $plan)
    {
        $request->user()->mealPlans()->findOrFail($plan)->delete();

        return $request->is('api/*') ? response()->noContent() : redirect('/meal-plans')->with('status', 'Đã ẩn thực đơn. Tạo lại cùng tuần để khôi phục các món.');
    }
}

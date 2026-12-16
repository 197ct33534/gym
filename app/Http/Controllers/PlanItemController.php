<?php

namespace App\Http\Controllers;

use App\Actions\PlanMeals;
use App\Http\Requests\PlanItemRequest;
use Illuminate\Http\Request;

class PlanItemController extends Controller
{
    public function index(Request $request, int $plan, ?int $item = null)
    {
        $query = $request->user()->mealPlans()->findOrFail($plan)->items();

        return response()->json(['data' => $item === null ? $query->get() : $query->findOrFail($item)]);
    }

    public function form(Request $request, int $plan, ?int $item = null)
    {
        $menu = $request->user()->mealPlans()->findOrFail($plan);
        $line = $item === null ? null : $menu->items()->findOrFail($item);
        $request->validate(['day' => 'sometimes|integer|between:0,6', 'slot' => 'sometimes|in:breakfast,lunch,dinner']);

        return view('plans.form', compact('menu', 'line'));
    }

    public function save(PlanItemRequest $request, PlanMeals $action, int $plan, ?int $item = null)
    {
        $line = $action->save($request->user(), $plan, $request->validated(), $item);

        return $request->is('api/*') ? response()->json(['data' => $line], $item === null ? 201 : 200) : redirect('/meal-plans/'.$plan.'#day-'.$line->day_offset)->with('status', 'Đã cập nhật định lượng và tổng dinh dưỡng.');
    }

    public function destroy(Request $request, int $plan, int $item)
    {
        $line = $request->user()->mealPlans()->findOrFail($plan)->items()->findOrFail($item);
        $line->delete();

        return $request->is('api/*') ? response()->noContent() : redirect('/meal-plans/'.$plan.'#day-'.$line->day_offset);
    }
}

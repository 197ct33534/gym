<?php

namespace App\Http\Controllers;

use App\Actions\LogMeal;
use App\Http\Requests\CopyMealRequest;
use App\Models\MealLog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CopyMealController extends Controller
{
    public function review(Request $request, int $plan)
    {
        $user = $request->user();
        $menu = $user->mealPlans()->findOrFail($plan);
        $data = $request->validate(['day_offset' => 'required|integer|between:0,6', 'slot' => 'required|in:breakfast,lunch,dinner']);
        $date = $menu->dateFor($data['day_offset']);
        abort_if($date > now($user->profile->timezone)->toDateString(), 404);
        $lines = $menu->items()->where($data)->doesntHave('diaryEntries')->get();

        return view('plans.review', ['menu' => $menu, 'date' => $date, 'lines' => $lines, 'label' => MealLog::SLOTS[$data['slot']]] + $data);
    }

    public function store(CopyMealRequest $request, LogMeal $action, int $plan)
    {
        $user = $request->user();
        $menu = $user->mealPlans()->findOrFail($plan);
        $data = $request->validated();
        $data['logged_on'] = $menu->dateFor($data['day_offset']);
        if ($data['logged_on'] > now($user->profile->timezone)->toDateString()) {
            throw ValidationException::withMessages(['day_offset' => 'Chưa thể xác nhận bữa của ngày tương lai.']);
        }
        $meal = $action->handle($user, $data, $menu);

        return $request->is('api/*') ? response()->json(['data' => $meal->load('items')], 201) :
            redirect('/diary?date='.$meal->logged_on.'#'.$meal->slot)->with('status', 'Đã ghi lượng thực tế vào nhật ký.');
    }
}

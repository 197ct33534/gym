<?php

namespace App\Http\Controllers;

use App\Services\ShoppingList;
use Illuminate\Http\Request;

class ShoppingController extends Controller
{
    public function index(Request $request, ShoppingList $shopping, int $plan)
    {
        $menu = $request->user()->mealPlans()->findOrFail($plan);
        $rows = $shopping->rows($menu);

        return $request->is('api/*') ? response()->json(['data' => $rows]) : view('plans.shopping', compact('menu', 'rows'));
    }

    public function check(Request $request, ShoppingList $shopping, int $plan)
    {
        $data = $request->validate(['key' => 'required|string|size:64', 'checked' => 'required|boolean']);
        $shopping->check($request->user(), $plan, $data['key'], $request->boolean('checked'));

        return $request->is('api/*') ? response()->noContent() : redirect('/meal-plans/'.$plan.'/shopping#item-'.$data['key']);
    }
}

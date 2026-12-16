<?php

namespace App\Http\Controllers;

use App\Actions\SaveFood;
use App\Http\Requests\FoodRequest;
use App\Models\Food;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FoodController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->is('api/*')) {
            return view('foods.index');
        }
        $input = $request->validate(['q' => 'nullable|string|max:120', 'favorite' => 'boolean']);
        $user = $request->user();
        $list = Food::search($user, $input['q'] ?? '', $request->boolean('favorite'))->paginate(20);
        $ids = $user->favorites()->whereIn('foods.id', $list->pluck('id'))->pluck('foods.id');

        return $list->through(function ($food) use ($ids) {
            $food->favorite = $ids->contains($food->id);

            return $food;
        });
    }

    public function form(?Food $food = null)
    {
        if ($food) {
            Gate::authorize('update', $food);
        }

        return view('foods.form', ['food' => $food]);
    }

    public function show(Food $food)
    {
        Gate::authorize('view', $food);

        return response()->json(['data' => $food->load('nutrition')]);
    }

    public function save(FoodRequest $request, SaveFood $save, ?Food $food = null)
    {
        $saved = $save->handle($request->user(), $request->validated(), $food);

        return $request->is('api/*') ? response()->json(['data' => $saved], $food ? 200 : 201) : redirect('/foods')->with('status', 'Đã lưu '.$saved->name.'.');
    }

    public function destroy(Request $request, Food $food)
    {
        Gate::authorize('delete', $food);
        $food->delete();

        return $request->is('api/*') ? response()->noContent() : redirect('/foods')->with('status', 'Đã xóa món khỏi kho. Nhật ký cũ được giữ nguyên.');
    }

    public function favorite(Request $request, Food $food)
    {
        Gate::authorize('view', $food);
        $favorites = $request->user()->favorites();
        if ($request->isMethod('put')) {
            $favorites->syncWithoutDetaching([$food->id]);
        } else {
            $favorites->detach($food->id);
        }

        return response()->noContent();
    }
}

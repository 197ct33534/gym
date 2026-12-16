<?php

namespace App\Livewire;

use App\Models\Food;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class FoodSearch extends Component
{
    use WithPagination;

    public string $query = '';

    public bool $favorites = false;

    public function updatedQuery(): void
    {
        $this->resetPage();
    }

    public function updatedFavorites(): void
    {
        $this->resetPage();
    }

    public function toggle(int $id): void
    {
        $food = Food::visible(auth()->user())->findOrFail($id);
        Gate::authorize('view', $food);
        auth()->user()->favorites()->toggle([$id]);
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        $foods = Food::search($user, mb_substr($this->query, 0, 120), $this->favorites)->paginate(12);
        $stars = $user->favorites()->whereIn('foods.id', $foods->pluck('id'))->pluck('foods.id');

        return view('livewire.food-search', compact('foods', 'stars'));
    }
}

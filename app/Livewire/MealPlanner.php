<?php

namespace App\Livewire;

use App\Models\Food;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class MealPlanner extends Component
{
    use WithPagination;

    #[Locked]
    public ?array $original = null;

    public string $query = '';

    public ?int $selected = null;

    public bool $favorites = false;

    public string $unit = 'g';

    public function mount(?array $original, string $unit): void
    {
        $this->original = $original;
        $this->selected = old('food_id', $original['food_id'] ?? null);
        $this->unit = old('unit', $unit);
    }

    public function updatedQuery(): void
    {
        $this->resetPage();
    }

    public function updatedFavorites(): void
    {
        $this->resetPage();
    }

    public function choose(int $id): void
    {
        $food = Food::visible(auth()->user())->findOrFail($id);
        $this->selected = $id;
        $this->unit = $this->original && $this->original['food_id'] === $id ? $this->original['base_unit'] : $food->base_unit;
    }

    public function render()
    {
        $user = auth()->user();
        $foods = Food::search($user, mb_substr($this->query, 0, 120), $this->favorites)->simplePaginate(5);
        $choice = null;
        if ($this->selected) {
            $choice = ($this->original['food_id'] ?? null) === $this->selected ? $this->original : Food::visible($user)->find($this->selected)?->toArray();
        }

        return view('livewire.meal-planner', compact('foods', 'choice'));
    }
}

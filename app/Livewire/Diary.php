<?php

namespace App\Livewire;

use App\Models\Food;
use App\Models\MealLog;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Diary extends Component
{
    use WithPagination;

    #[Locked]
    public string $date;

    #[Locked]
    public string $uuid;

    public string $slot;

    public string $query = '';

    public bool $favorites = false;

    public array $items = [];

    public function mount(string $date): void
    {
        $this->date = $date;
        $this->uuid = (string) Str::uuid();
        $slot = old('slot', request('slot'));
        $this->slot = is_string($slot) && isset(MealLog::SLOTS[$slot]) ? $slot : 'breakfast';
        $this->items = collect(old('items', []))->filter(fn ($item) => is_array($item) && isset($item['food_id'],$item['amount'],$item['unit']))->take(30)->values()->all();
    }

    public function updatedQuery(): void
    {
        $this->resetPage();
    }

    public function updatedFavorites(): void
    {
        $this->resetPage();
    }

    public function add(int $id): void
    {
        if (count($this->items) >= 30) {
            return;
        }
        $food = Food::visible(auth()->user())->findOrFail($id);
        $this->items[] = ['food_id' => $food->id, 'amount' => 1, 'unit' => 'serving'];
    }

    public function remove(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function render()
    {
        $user = auth()->user();
        $foods = Food::search($user, mb_substr($this->query, 0, 120), $this->favorites)->simplePaginate(6);
        $selected = Food::visible($user)->whereIn('id', array_column($this->items, 'food_id'))->get()->keyBy('id');

        return view('livewire.diary', compact('foods', 'selected'));
    }
}

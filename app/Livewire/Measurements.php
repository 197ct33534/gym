<?php

namespace App\Livewire;

use App\Queries\WeightTrend;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Measurements extends Component
{
    #[Locked]
    public string $date;

    #[Locked]
    public int $days;

    #[Locked]
    public string $today;

    public function render(WeightTrend $trend)
    {
        return view('livewire.measurements', $trend->range(auth()->user(), $this->date, $this->days));
    }
}

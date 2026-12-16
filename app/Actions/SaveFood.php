<?php

namespace App\Actions;

use App\Models\Food;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveFood
{
    public function handle(User $user, array $data, ?Food $food = null): Food
    {
        return DB::transaction(function () use ($user, $data, $food) {
            $food = $food ? $user->foods()->lockForUpdate()->findOrFail($food->id) : $user->foods()->make();
            $food->fill($data + ['density_g_ml' => null])->save();
            $food->versions()->create([
                'version' => 1 + (int) $food->versions()->max('version'),
                'source_ref' => $food->source,
            ] + $data);

            return $food->load('nutrition');
        });
    }
}

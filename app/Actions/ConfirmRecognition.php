<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConfirmRecognition
{
    public function handle(User $user, int $id, int $revision): void
    {
        DB::transaction(function () use ($user, $id, $revision) {
            $user->profile()->lockForUpdate()->firstOrFail();
            $d = $user->recognitions()->lockForUpdate()->findOrFail($id);
            abort_unless($d->revision === $revision, 409);
            if ($d->status === 'confirmed') {
                return;
            }
            abort_if($d->expired(), 410);
            abort_unless($d->status === 'ready', 409);
            $meal = $user->meals()->firstOrCreate(['logged_on' => $d->logged_on, 'slot' => $d->slot], ['timezone' => $d->timezone]);
            foreach ($d->answers['snapshots'] as $item) {
                $meal->items()->create($item + ['origin' => 'ai_estimate', 'recognition_id' => $id, 'confirmed_at' => now()]);
            }
            $d->confirmed_at = now();
            $d->status = 'confirmed';
            $d->save();
        });
    }
}

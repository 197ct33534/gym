<?php

namespace App\Actions;

use App\Models\Recognition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DiscardRecognition
{
    public function handle(int $id, bool $cleanup = false): void
    {
        DB::transaction(function () use ($id, $cleanup) {
            $draft = Recognition::lockForUpdate()->findOrFail($id);
            if ($cleanup && $draft->expires_at->isFuture()) {
                return;
            }
            if (! $cleanup && $draft->status === 'confirmed') {
                abort(409);
            }
            if (! $draft->image_path || Storage::disk('local')->delete($draft->image_path)) {
                $draft->image_path = null;
            }
            $draft->proposal = null;
            $draft->answers = null;
            if ($draft->status !== 'confirmed') {
                $draft->status = $cleanup ? 'expired' : 'cancelled';

            }
            $draft->save();
        });
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmRecognition;
use App\Actions\DiscardRecognition;
use App\Actions\ReviewRecognition;
use App\Http\Requests\RecognitionRequest;
use App\Jobs\AnalyzeMeal;
use App\Models\Food;
use App\Services\FitnessAI;
use App\Services\MealPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RecognitionController extends Controller
{
    public function index(Request $r, FitnessAI $api)
    {
        $user = $r->user();
        abort_unless($user->profile, 403);
        $drafts = $user->recognitions()->where('expires_at', '>', now())->whereNotIn('status', ['cancelled', 'confirmed'])->latest('id')->get();
        $enabled = $api->available();
        $today = now($user->profile->timezone)->toDateString();
        $data = compact('drafts', 'enabled', 'today');

        return $r->is('api/*') ? response()->json($data) : view('recognitions.index', $data);
    }

    public function store(RecognitionRequest $r, FitnessAI $api, MealPhoto $photos)
    {
        abort_unless($api->available(), 503, 'Chưa cấu hình AI.');
        $user = $r->user();
        $path = $photos->store($r->file('photo'), $user->id);
        try {
            $d = DB::transaction(function () use ($user, $path, $r, $api) {
                $d = $user->recognitions()->create($r->safe()->only(['logged_on', 'slot']) + ['timezone' => $user->profile->timezone, 'image_path' => $path, 'expires_at' => now()->addDay(), 'status' => 'pending']);
                AnalyzeMeal::dispatch($d->id, $api->provider());

                return $d;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return $r->is('api/*') ? response()->json($d->refresh(), 202) : redirect("/recognitions/$d->id");
    }

    public function show(Request $r, int $id)
    {
        $d = $r->user()->recognitions()->findOrFail($id);
        abort_if($d->expired(), 410);
        if ($r->is('api/*')) {
            return response()->json($d);
        }
        $foods = Food::visible($r->user())->orderBy('name')->get();

        return view('recognitions.show', compact('d', 'foods'));
    }

    public function photo(Request $r, int $id)
    {
        $d = $r->user()->recognitions()->findOrFail($id);
        abort_unless($d->image_path && $d->expires_at->isFuture() && $d->status !== 'cancelled', 404);

        return Storage::disk('local')->response($d->image_path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function review(RecognitionRequest $r, int $id, ReviewRecognition $action)
    {
        $action->handle($r->user(), $id, $r->validated());

        return $r->is('api/*') ? $this->show($r, $id) : redirect("/recognitions/$id");
    }

    public function confirm(RecognitionRequest $r, int $id, ConfirmRecognition $action)
    {
        $action->handle($r->user(), $id, $r->integer('revision'));
        $date = $r->user()->recognitions()->findOrFail($id)->logged_on;

        return $r->is('api/*') ? response()->noContent() : redirect("/diary?date=$date");
    }

    public function destroy(Request $r, int $id, DiscardRecognition $action)
    {
        $action->handle($r->user()->recognitions()->findOrFail($id)->id);

        return $r->is('api/*') ? response()->noContent() : redirect('/recognitions');
    }
}

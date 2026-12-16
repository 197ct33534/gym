<?php

namespace App\Http\Controllers;

use App\Actions\AskCoach;
use App\Http\Requests\CoachRequest;
use App\Services\FitnessAI;
use Illuminate\Http\Request;

class CoachController extends Controller
{
    public function index(Request $r, ?int $id = null)
    {
        $user = $r->user();
        abort_unless($user->profile, 403);
        $thread = $id ? $user->conversations()->with(['messages' => fn ($q) => $q->orderBy('id')])->findOrFail($id) : null;
        if ($r->is('api/*') && $thread) {
            return response()->json($thread)->header('Cache-Control', 'private, no-store');
        }
        $threads = $user->conversations()->latest('updated_at')->latest('id')->paginate(15);
        $enabled = app(FitnessAI::class)->available('coach');

        return ($r->is('api/*') ? response()->json($threads) : response()->view('coach', compact('threads', 'thread', 'enabled')))->header('Cache-Control', 'private, no-store');
    }

    public function ask(CoachRequest $r, AskCoach $action, ?int $id = null)
    {
        $thread = $action->handle($r->user(), $id, $r->validated());

        return $r->is('api/*') ? response()->json(['id' => $thread->id], 202) : redirect("/conversations/$thread->id/messages");
    }

    public function destroy(Request $r, int $id)
    {
        $r->user()->conversations()->findOrFail($id)->delete();

        return $r->is('api/*') ? response()->noContent() : redirect('/conversations');
    }
}

<?php

namespace App\Actions;

use App\Jobs\AnswerCoach;
use App\Models\AiConversation;
use App\Models\User;
use App\Services\FitnessAI;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AskCoach
{
    public function handle(User $user, ?int $id, array $data): AiConversation
    {
        return DB::transaction(function () use ($user, $id, $data) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $thread = $id ? $user->conversations()->lockForUpdate()->findOrFail($id) : null;
            $prior = $user->conversations()->whereHas('messages', fn ($q) => $q->where('request_uuid', $data['request_uuid'])->where('role', 'user'))->first();
            if ($prior) {
                abort_if(($id && $id !== $prior->id) || $prior->messages()->where('request_uuid', $data['request_uuid'])->where('role', 'user')->value('content') !== $data['question'], 409);

                return $prior;
            }
            $api = app(FitnessAI::class);
            $model = $api->model('coach');
            abort_unless($api->available('coach'), 503, 'Chưa cấu hình AI Coach.');
            $thread ??= $user->conversations()->create(['title' => Str::limit($data['question'], 70), 'timezone' => $profile->timezone]);
            abort_if($thread->messages()->whereIn('status', ['pending', 'processing'])->exists(), 409, 'Đang xử lý câu hỏi trước.');
            $base = ['timezone' => $profile->timezone, 'context_date' => now($profile->timezone)->toDateString(), 'request_uuid' => $data['request_uuid']];
            $thread->messages()->create($base + ['role' => 'user', 'content' => $data['question'], 'status' => 'completed']);
            $message = $thread->messages()->create($base + ['role' => 'assistant', 'model' => $model, 'status' => 'pending']);
            $thread->touch();
            AnswerCoach::dispatch($message->id, $api->provider());

            return $thread;
        });
    }
}

<?php

namespace App\Jobs;

use App\Models\AiMessage;
use App\Queries\CoachContext;
use App\Services\AnalysisFailure;
use App\Services\CoachReply;
use App\Services\FitnessAI;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnswerCoach implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 50;

    public bool $failOnTimeout = true;

    public function __construct(public int $id, public string $provider = 'openai') {}

    public function handle(FitnessAI $api, CoachContext $query, CoachReply $reply): void
    {
        $q = AiMessage::whereKey($this->id)->where('role', 'assistant');
        if (! (clone $q)->where('status', 'pending')->update(['status' => 'processing'])) {
            return;
        }
        $start = hrtime(true);
        $category = 'success';
        $attempt = $this->attempts();
        try {
            if (($this->provider ?? 'openai') !== $api->provider()) {
                throw new AnalysisFailure('provider_changed');
            }
            $message = $q->first();
            if (! $message?->conversation) {
                return;
            }
            $user = $message->conversation->user;
            $context = $query->read($user, $message->context_date);
            $history = $message->conversation->messages()->where('id', '<', $message->id)->where('status', 'completed')->latest('id')->limit(7)->get(['role', 'content', 'context_date'])->reverse()->values()->toArray();
            $result = $api->coach($context, $history, $message->model);
            $content = $reply->render($user, $context, $result);
            $q->where('status', 'processing')->update(['status' => 'completed', 'content' => $content]);
        } catch (Throwable $e) {
            $category = $e instanceof AnalysisFailure ? $e->getMessage() : 'internal';
            $delay = $e instanceof AnalysisFailure ? $e->retryAfter : null;
            if ($delay !== null && $delay < 86400 && $attempt < 3 && (clone $q)->where('status', 'processing')->update(['status' => 'pending'])) {
                $this->release(max($delay, 2 ** $attempt + random_int(0, 3)));

                return;
            }
            $this->failed();
        } finally {
            Log::info('FIT90 coach', ['id' => $this->id, 'attempt' => $attempt, 'result' => $category, 'duration_ms' => (int) ((hrtime(true) - $start) / 1e6)]);
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        AiMessage::whereKey($this->id)->where('role', 'assistant')->whereIn('status', ['processing', 'pending'])->update(['status' => 'failed']);
    }
}

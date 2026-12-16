<?php

namespace App\Jobs;

use App\Models\Recognition;
use App\Services\AnalysisFailure;
use App\Services\FitnessAI;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AnalyzeMeal implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 50;

    public bool $failOnTimeout = true;

    public function __construct(public int $recognitionId, public string $provider = 'openai') {}

    public function handle(FitnessAI $api): void
    {
        $query = Recognition::whereKey($this->recognitionId);
        if (! (clone $query)->where('status', 'pending')->where('expires_at', '>', now())->update(['status' => 'processing'])) {
            return;
        }
        $started = hrtime(true);
        $attempt = $this->attempts();
        $category = 'success';
        try {
            if (($this->provider ?? 'openai') !== $api->provider()) {
                throw new AnalysisFailure('provider_changed');
            }
            $row = $query->firstOrFail();
            $photo = Storage::disk('local')->get($row->image_path);
            if (! $photo) {
                throw new AnalysisFailure('missing_image');
            }
            $proposal = $api->identify($photo);
            $query->where('status', 'processing')->where('expires_at', '>', now())->update(['status' => 'needs_input', 'proposal' => json_encode($proposal, JSON_THROW_ON_ERROR)]);
        } catch (Throwable $e) {
            $category = $e instanceof AnalysisFailure ? $e->getMessage() : 'internal';
            $delay = $e instanceof AnalysisFailure ? $e->retryAfter : null;
            if ($delay !== null && $delay < 86400 && $attempt < 3) {
                $delay = max($delay, 2 ** $attempt + random_int(0, 3));
                if ((clone $query)->where('status', 'processing')->where('expires_at', '>', now()->addSeconds($delay))->update(['status' => 'pending'])) {
                    $this->release($delay);

                    return;
                }
            }
            $this->failed();
        } finally {
            Log::info('FIT90 recognition', ['id' => $this->recognitionId, 'attempt' => $attempt, 'result' => $category, 'duration_ms' => (int) ((hrtime(true) - $started) / 1e6)]);
        }
    }

    public function failed(?Throwable $exception = null): void
    {
        Recognition::whereKey($this->recognitionId)->whereIn('status', ['pending', 'processing'])->update(['status' => 'failed']);
    }
}

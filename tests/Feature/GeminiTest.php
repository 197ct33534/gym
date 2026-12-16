<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeMeal;
use App\Models\Recognition;
use App\Models\User;
use App\Services\FitnessAI;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class GeminiTest extends TestCase
{
    use RefreshDatabase;

    private function answer(array $body): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['thought' => true, 'text' => 'hidden'], ['text' => json_encode($body)]]]]]];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['services.ai_provider' => 'gemini', 'services.gemini.key' => 'fixture-secret', 'services.gemini.coach_model' => 'gemini-test-chat', 'services.gemini.vision_model' => 'gemini-test-image']);
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($user);
    }

    private function photo(): array
    {
        return ['photo' => UploadedFile::fake()->image('sample.png'), 'consent' => true, 'logged_on' => today()->toDateString(), 'slot' => 'lunch'];
    }

    public function test_chat_uses_gemini_and_renders_only_verified_information(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->answer(['topic' => 'summary', 'items' => []]))]);
        $this->get('/conversations')->assertSee('Google Gemini')->assertDontSee('fixture-secret');
        $id = $this->postJson('/api/v1/conversations', ['question' => 'Hôm nay thế nào?', 'request_uuid' => (string) Str::uuid(), 'consent' => true])->assertAccepted()->json('id');
        $this->get("/conversations/$id/messages")->assertSee('Chưa có bữa')->assertDontSee('fixture-secret');
        $this->assertDatabaseHas('ai_messages', ['model' => 'gemini-test-chat', 'status' => 'completed']);
        Http::assertSent(fn ($r) => $r->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-chat:generateContent' && $r->hasHeader('x-goog-api-key', 'fixture-secret') && ! str_contains($r->body(), 'fixture-secret') && $r['generationConfig']['responseMimeType'] === 'application/json' && isset($r['generationConfig']['responseJsonSchema']['properties']['topic']));
    }

    public function test_image_requires_review_and_has_no_automatic_write(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->answer(['question' => 'Khẩu phần?', 'foods' => [['name' => 'Cơm', 'preparation' => 'Chín', 'min_g' => 80, 'max_g' => 120]]]))]);
        $this->get('/recognitions')->assertSee('Google Gemini')->assertDontSee('fixture-secret');
        $this->postJson('/api/v1/recognitions', $this->photo())->assertAccepted()->assertJsonPath('status', 'needs_input')->assertJsonPath('proposal.foods.0.name', 'Cơm');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'gemini-test-image:generateContent') && $r['contents'][0]['parts'][1]['inlineData']['mimeType'] === 'image/jpeg' && str_starts_with($r['contents'][0]['parts'][1]['inlineData']['data'], '/9j/'));
        $this->assertDatabaseCount('meal_logs', 0);
    }

    public function test_blocked_image_fails_closed(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['promptFeedback' => ['blockReason' => 'SAFETY']])]);
        $this->postJson('/api/v1/recognitions', $this->photo())->assertAccepted()->assertJsonPath('status', 'failed');
        $this->assertDatabaseCount('meal_logs', 0);
    }

    public function test_provider_switch_never_forwards_queued_image(): void
    {
        Queue::fake();
        $this->postJson('/api/v1/recognitions', $this->photo())->assertAccepted();
        config(['services.ai_provider' => 'openai', 'services.openai.key' => 'other']);
        Queue::assertPushed(AnalyzeMeal::class, function ($job) {
            $job->handle(app(FitnessAI::class));

            return true;
        });
        Http::assertNothingSent();
        $this->assertSame('failed', Recognition::sole()->status);
    }
}

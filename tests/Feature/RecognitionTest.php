<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeMeal;
use App\Models\Food;
use App\Models\Recognition;
use App\Models\User;
use App\Services\FitnessAI;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecognitionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private array $payload;

    private string $url = '/api/v1/recognitions';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['services.openai.key' => 'test-key']);
        $this->user = $this->account();
        $this->actingAs($this->user);
        $this->payload = ['photo' => UploadedFile::fake()->image('meal.png'), 'slot' => 'lunch', 'logged_on' => today()->toDateString(), 'consent' => true];
    }

    private function account(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    private function upload(string $text = '{"question":"Bao nhiêu?","foods":[]}'): Recognition
    {
        Http::fake(['api.openai.com/*' => Http::response(['status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => $text]]]]])]);
        $this->postJson($this->url, $this->payload)->assertStatus(202)->assertJsonMissingPath('image_path');
        $this->assertDatabaseCount('meal_logs', 0);

        return Recognition::sole();
    }

    public function test_requires_consent_valid_image_and_configuration(): void
    {
        $this->postJson($this->url, ['consent' => false, 'photo' => UploadedFile::fake()->create('bad.txt')] + $this->payload)->assertJsonValidationErrors(['consent', 'photo']);
        $this->postJson($this->url, ['photo' => UploadedFile::fake()->image('large.jpg')->size(5121)] + $this->payload)->assertJsonValidationErrors('photo');
        config(['services.openai.key' => null]);
        $this->postJson($this->url, $this->payload)->assertStatus(503);
        Http::assertNothingSent();
        $this->assertDatabaseCount('recognitions', 0);
    }

    public function test_ambiguous_photo_stays_private_and_can_be_cancelled(): void
    {
        $d = $this->upload();
        $this->assertSame('needs_input', $d->status);
        Http::assertSent(fn ($r) => $r['store'] === false && str_starts_with($r['input'][0]['content'][1]['image_url'], 'data:image/jpeg;base64,'));
        $url = "$this->url/$d->id";
        $this->get("$url/photo")->assertOk();
        $this->actingAs($this->account());
        $this->getJson($url)->assertNotFound();
        $this->get("$url/photo")->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->actingAs($this->user);
        $this->deleteJson($url)->assertNoContent();
        Storage::disk('local')->assertMissing($d->image_path);
        $this->postJson("$url/confirm", ['revision' => 0, 'confirmed' => true])->assertConflict();
        $this->assertDatabaseCount('meal_logs', 0);
    }

    public function test_invalid_json_fails_closed(): void
    {
        $this->assertSame('failed', $this->upload('bad')->status);
    }

    public function test_expiry_blocks_writes_and_schedule_removes_photo(): void
    {
        $d = $this->upload();
        $this->travel(25)->hours();
        $this->postJson("$this->url/$d->id/confirm", ['revision' => 0, 'confirmed' => true])->assertStatus(410);
        $this->travelTo(now()->startOfHour());
        $this->artisan('schedule:run');
        Storage::disk('local')->assertMissing($d->image_path);
        $this->assertDatabaseCount('meal_logs', 0);
    }

    public function test_retries_timeout_and_honours_rate_limit(): void
    {
        $d = $this->user->recognitions()->create(['logged_on' => today(), 'slot' => 'lunch', 'timezone' => 'UTC', 'expires_at' => now()->addDay(), 'image_path' => 'test.jpg']);
        Storage::disk('local')->put('test.jpg', 'fixture');
        Http::fakeSequence()->push('', 429, ['Retry-After' => '12'])->pushFailedConnection();
        foreach ([12, null] as $delay) {
            $job = (new AnalyzeMeal($d->id))->withFakeQueueInteractions();
            $job->handle(app(FitnessAI::class));
            $job->assertReleased($delay);
            $this->assertSame('pending', $d->refresh()->status);
        }
        $this->assertDatabaseCount('meal_logs', 0);
    }

    public function test_review_and_explicit_versioned_confirmation(): void
    {
        $this->seed(FoodSeeder::class);
        $d = $this->upload('{"question":"Bao nhiêu?","foods":[{"name":"Cơm","preparation":"chín","min_g":90,"max_g":120}]}');
        $url = "$this->url/$d->id";
        $item = ['food_id' => Food::where('fdc_id', 169757)->firstOrFail()->id, 'min' => 90, 'amount' => 100, 'max' => 120, 'unit' => 'g'];
        $data = ['revision' => 0, 'detail' => 'Cơm hấp', 'items' => [$item]];
        $this->patchJson($url, ['items' => [['amount' => 130] + $item]] + $data)->assertUnprocessable();
        $this->patchJson($url, $data)->assertOk()->assertJsonPath('answers.totals.kcal.amount', '130.000')->assertJsonPath('answers.totals.kcal.min', '117.000');
        $this->assertDatabaseCount('meal_logs', 0);
        $this->postJson("$url/confirm", ['revision' => 1])->assertUnprocessable();
        $this->postJson("$url/confirm", ['revision' => 0, 'confirmed' => true])->assertConflict();
        $this->get('/recognitions')->assertOk();
        $this->get("/recognitions/$d->id")->assertOk()->assertSee('Cơm hấp');
        for ($i = 0; $i < 2; $i++) {
            $this->postJson("$url/confirm", ['revision' => 1, 'confirmed' => true, 'kcal' => 1])->assertNoContent();
        }
        $this->assertDatabaseCount('meal_log_items', 1);
        $this->assertDatabaseHas('meal_log_items', ['origin' => 'ai_estimate', 'kcal' => 130]);
        $this->get('/diary')->assertOk()->assertSee('AI ước tính');
    }
}

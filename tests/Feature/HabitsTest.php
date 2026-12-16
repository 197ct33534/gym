<?php

namespace Tests\Feature;

use App\Actions\SetGoals;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HabitsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(17, 10));
        $this->user = $this->member();
        $this->actingAs($this->user);
        app(SetGoals::class)->handle($this->user, config('onboarding.goals') + ['effective_on' => '2026-12-16', 'water_ml' => 500, 'active_minutes' => 30]);
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_water_local_midnight_duplicate_retry_changes_and_deletion(): void
    {
        $url = '/api/v1/water';
        $data = ['logged_on' => '2026-12-16', 'volume_ml' => 250, 'drank_at' => '00:05', 'request_uuid' => (string) Str::uuid()];
        $id = $this->postJson($url, $data)->assertCreated()->json('data.id');
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, ['volume_ml' => 500] + $data)->assertConflict();
        $this->assertSame('2026-12-15 17:05', $this->user->water()->sole()->drank_at->format('Y-m-d H:i'));
        $this->postJson($url, ['request_uuid' => (string) Str::uuid()] + $data)->assertCreated();
        $this->getJson($url.'?date=2026-12-16')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/dashboard')->assertJsonPath('data.habits.water_ml.value', 500)->assertJsonPath('data.habits.water_ml.met', true);
        $this->patchJson("$url/$id", ['volume_ml' => 100])->assertOk();
        $this->get('/habits')->assertOk()->assertSee('350 ml')->assertSee('Còn 150 ml');
        $this->deleteJson("$url/$id")->assertNoContent();
        $this->getJson('/api/v1/dashboard')->assertJsonPath('data.habits.water_ml.value', 250);
    }

    public function test_missing_zero_partial_update_and_restore(): void
    {
        $day = ['logged_on' => '2026-12-16'];
        $url = '/api/v1/habits';
        $id = $this->postJson($url, $day + ['active_minutes' => 0])->assertCreated()->json('data.id');
        $this->postJson($url, $day + ['sleep_minutes' => 420])->assertJsonValidationErrors('logged_on');
        $this->getJson('/api/v1/dashboard')->assertJsonPath('data.habits.active_minutes.value', 0)->assertJsonPath('data.habits.active_minutes.met', false)->assertJsonPath('data.habits.sleep_minutes.value', null);
        $this->patchJson("$url/$id", ['sleep_minutes' => 420])->assertJsonPath('data.active_minutes', 0);
        $this->patchJson("$url/$id", ['active_minutes' => null])->assertJsonPath('data.sleep_minutes', 420);
        $this->deleteJson("$url/$id")->assertNoContent();
        $this->postJson($url, $day + ['active_minutes' => 40])->assertJsonPath('data.id', $id)->assertJsonPath('data.sleep_minutes', null);
        $this->get('/habits')->assertOk()->assertSee('Đạt mục tiêu');
    }

    public function test_invalid_time_and_input_are_rejected(): void
    {
        $this->postJson('/api/v1/water', ['logged_on' => '2026-12-16', 'drank_at' => '00:11', 'volume_ml' => 1])->assertJsonValidationErrors('drank_at');
        $this->postJson('/api/v1/water', ['logged_on' => '2026-12-17', 'volume_ml' => 0])->assertJsonValidationErrors(['logged_on', 'volume_ml']);
        $this->postJson('/api/v1/habits', ['logged_on' => '2026-12-15', 'sleep_minutes' => 1441, 'active_minutes' => -3, 'completed' => true])->assertJsonValidationErrors(['sleep_minutes', 'active_minutes', 'completed']);
        $this->postJson('/api/v1/habits', ['logged_on' => '2026-12-15'])->assertJsonValidationErrors('sleep_minutes');
    }

    public function test_owner_scoped_records(): void
    {
        $other = $this->member();
        foreach (['habits' => ['active_minutes' => 30], 'water' => ['volume_ml' => 500]] as $kind => $fields) {
            $url = '/api/v1/'.$kind;
            $id = $this->actingAs($this->user)->postJson($url, $fields + ['logged_on' => '2026-12-15'])->assertCreated()->json('data.id');
            $this->actingAs($other)->getJson($url)->assertJsonCount(0, 'data');
            $this->getJson("$url/$id")->assertNotFound();
            $this->patchJson("$url/$id", $fields)->assertNotFound();
            $this->deleteJson("$url/$id")->assertNotFound();
        }
    }
}

<?php

namespace Tests\Feature;

use App\Actions\WorkoutSchedule;
use App\Models\User;
use App\Models\WorkoutLog;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private int $plan;

    private string $url;

    private array $set = ['position' => 1, 'set_no' => 1, 'reps' => 9, 'load_kg' => 12.25, 'rest_seconds' => 55];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ExerciseSeeder::class);
        $this->user = User::factory()->create();
        $this->user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($this->user);
        app(WorkoutSchedule::class)->template($this->user);
        $this->plan = $this->user->workoutPlans()->first()->id;
        $id = $this->postJson('/api/v1/workouts', ['workout_plan_id' => $this->plan])->assertCreated()->json('data.id');
        $this->url = '/api/v1/workouts/'.$id;
    }

    public function test_resume_snapshot_and_idempotent_finish(): void
    {
        $this->postJson('/api/v1/workouts', ['workout_plan_id' => $this->plan])->assertOk();
        $this->assertDatabaseCount('workout_logs', 1);
        $this->postJson($this->url.'/finish')->assertJsonValidationErrors('session');
        $this->postJson($this->url.'/sets', $this->set)->assertCreated();
        $this->postJson($this->url.'/sets', $this->set)->assertJsonValidationErrors('set_no');
        $this->getJson($this->url)->assertJsonCount(1, 'data.sets')->assertJsonPath('data.sets.0.rest_seconds', 55);
        $log = WorkoutLog::sole();
        $this->get('/workouts/'.$log->id)->assertOk()->assertSee('12.25 kg');
        $this->assertEquals(0, WorkoutLog::completed()->count());
        app(WorkoutSchedule::class)->save($this->user, null, $this->plan);
        $this->assertEquals('Thân trên · Đẩy', $log->fresh()->plan_snapshot['title']);
        $first = $this->postJson($this->url.'/finish')->assertOk()->json('data.finished_at');
        $this->travel(5)->minutes();
        $this->postJson($this->url.'/finish')->assertJsonPath('data.finished_at', $first);
        $this->assertEquals(1, WorkoutLog::completed()->count());
        $this->postJson($this->url.'/sets', $this->set)->assertJsonValidationErrors('session');
        $this->get('/workouts')->assertOk()->assertSee('Đã hoàn tất');
    }

    public function test_set_validation_edit_and_renumber(): void
    {
        $url = $this->url.'/sets';
        $this->postJson($url, ['position' => 55] + $this->set)->assertJsonValidationErrors('position');
        $this->postJson($url, ['reps' => 0, 'load_kg' => -1] + $this->set)->assertJsonValidationErrors(['reps', 'load_kg']);
        $id = $this->postJson($url, $this->set)->assertCreated()->json('data.id');
        $this->patchJson($url.'/'.$id, ['reps' => 8, 'load_kg' => 0, 'rest_seconds' => 0])->assertJsonPath('data.reps', 8);
        $this->postJson($url, ['set_no' => 2] + $this->set)->assertCreated();
        $this->deleteJson($url.'/'.$id)->assertNoContent();
        $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0.set_no', 1);
    }

    public function test_cross_account_access_and_cancel(): void
    {
        $this->actingAs(User::factory()->create())->getJson($this->url)->assertNotFound();
        $this->postJson($this->url.'/sets', $this->set)->assertNotFound();
        $this->postJson($this->url.'/finish')->assertNotFound();
        $this->deleteJson($this->url)->assertNotFound();
        $this->actingAs($this->user)->deleteJson($this->url)->assertNoContent();
        $this->assertEquals(0, $this->user->workouts()->count());
    }
}

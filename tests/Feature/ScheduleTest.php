<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_rejects_overlap_and_can_move_to_a_rest_day(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->seed(ExerciseSeeder::class);
        $this->seed(ExerciseSeeder::class);
        $this->assertDatabaseCount('exercises', 14);
        $this->actingAs($user)->post('/workout-plans/template')->assertRedirect();
        $this->get('/workout-plans')->assertOk()->assertSee('Sửa lịch');
        $this->post('/workout-plans/template')->assertSessionHasErrors('weekday');
        $this->getJson('/api/v1/workout-plans')->assertJsonCount(5, 'data');
        $plan = $user->workoutPlans()->first();
        $this->get('/workout-plans/'.$plan->id.'/edit')->assertOk();
        $url = '/api/v1/workout-plans/'.$plan->id;
        $data = ['title' => 'Test', 'weekday' => 2, 'lines' => [['exercise_id' => Exercise::first()->id, 'sets' => 2, 'reps' => 8, 'rest_seconds' => 45]]];
        $this->putJson($url, $data)->assertJsonValidationErrors('weekday');
        $this->assertNull($plan->fresh()->valid_until);
        $data['weekday'] = 4;
        $id = $this->putJson($url, $data)->assertOk()->json('data.id');
        $this->assertNotNull($plan->fresh()->valid_until);
        $this->deleteJson('/api/v1/workout-plans/'.$id)->assertNoContent();
        $this->getJson('/api/v1/workout-plans')->assertJsonCount(4, 'data');
    }

    public function test_library_and_plan_ownership(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $b->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $id = $this->actingAs($a)->postJson('/api/v1/exercises', ['name' => 'Riêng', 'muscle_group' => 'Vai'])->assertCreated()->json('data.id');
        $this->actingAs($b)->get('/exercises')->assertOk()->assertDontSee('Riêng');
        $this->deleteJson('/api/v1/exercises/'.$id)->assertNotFound();
        $this->postJson('/api/v1/workout-plans', ['title' => 'Test', 'weekday' => 1, 'lines' => [['exercise_id' => $id, 'sets' => 2, 'reps' => 8, 'rest_seconds' => 0]]])->assertJsonValidationErrors('lines');
        $this->assertDatabaseCount('workout_plans', 0);
    }
}

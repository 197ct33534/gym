<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\TrainingMatrix;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_day_rest_changes_and_week_boundaries(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 13)->setTime(17, 1));
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($user);
        $this->seed(ExerciseSeeder::class);
        $this->post('/workout-plans/template')->assertRedirect();
        $api = '/api/v1/dashboard';
        $id = $this->getJson($api)->assertJsonPath('data.date', '2026-12-14')->assertJsonPath('data.training.plan.lines_count', 3)->json('data.training.plan.id');
        $this->get('/dashboard')->assertOk()->assertSee('Bắt đầu tập');
        $log = $this->postJson('/api/v1/workouts', ['workout_plan_id' => $id])->json('data.id');
        $this->postJson('/api/v1/workouts/'.$log.'/sets', ['position' => 1, 'set_no' => 1, 'reps' => 10, 'load_kg' => 0, 'rest_seconds' => 0])->assertCreated();
        $this->getJson($api)->assertJsonPath('data.training.week_completed', 0)->assertJsonPath('data.training.active_id', $log);
        $this->travel(1)->day();
        $this->getJson($api)->assertJsonPath('data.training.active_id', $log)->assertJsonCount(0, 'data.training.sessions')->assertJsonPath('data.training.active_date', '2026-12-14');
        $this->get('/dashboard')->assertSee('14/12/2026')->assertSee('Tiếp tục buổi đang tập');
        $this->postJson('/api/v1/workouts/'.$log.'/finish')->assertOk();
        $this->deleteJson('/api/v1/workout-plans/'.$id)->assertNoContent();
        $this->getJson($api.'?date=2026-12-14')->assertJsonPath('data.training.completed', 1)->assertJsonPath('data.training.plan.id', $id)->assertJsonPath('data.training.plan_completed', true);
        $matrix = app(TrainingMatrix::class)->read($user, '2026-12-17');
        $this->assertCount(90, $matrix['cells']);
        $this->assertSame(1, $matrix['count']);
        $this->assertSame('empty', $matrix['cells']['2026-12-13']);
        $this->assertSame('done', $matrix['cells']['2026-12-14']);
        $this->assertSame('planned', $matrix['cells']['2026-12-15']);
        $this->assertSame('future', $matrix['cells']['2026-12-16']);
        $this->getJson($api.'?date=2026-12-17')->assertJsonPath('data.training.plan', null)->assertJsonPath('data.training.scheduled', true)->assertJsonPath('data.training.week_completed', 1);
        $this->getJson($api.'?date=2026-12-21')->assertJsonPath('data.training.week_completed', 0);
        $this->deleteJson('/api/v1/workouts/'.$log)->assertNoContent();
        $this->getJson($api)->assertJsonPath('data.training.week_completed', 0);
    }
}

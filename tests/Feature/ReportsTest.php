<?php

namespace Tests\Feature;

use App\Actions\SetGoals;
use App\Actions\WorkoutSchedule;
use App\Models\Food;
use App\Models\User;
use Database\Seeders\ExerciseSeeder;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(17, 1));
        $this->user = $this->member();
        $this->actingAs($this->user);
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_short_month_leap_year_empty_period_and_year_boundary(): void
    {
        $this->getJson('/api/v1/reports?period=month&date=2025-02-15')->assertOk()->assertJsonPath('data.current.length', 28)
            ->assertJsonPath('data.previous.length', 31)->assertJsonPath('data.current.metrics.kcal.average', null)->assertJsonPath('data.differences.kcal', null);
        $this->getJson('/api/v1/reports?period=month&date=2024-02-29')->assertJsonPath('data.current.length', 29);
        $this->getJson('/api/v1/reports?period=week&date=2025-01-01')->assertJsonPath('data.current.from', '2024-12-30')->assertJsonPath('data.current.to', '2025-01-05');
        $this->getJson('/api/v1/reports')->assertJsonPath('data.current.to', '2026-12-16')->assertJsonPath('data.previous.length', 3);
        $this->get('/reports?period=month&date=2025-02-15')->assertOk()->assertSee('0/28 ngày ghi');
        $this->getJson('/api/v1/reports?period=quarter&date=2026-12-17')->assertJsonValidationErrors(['period', 'date']);
    }

    public function test_daily_reconciliation_goals_missing_days_and_deleted_food(): void
    {
        $this->seed(FoodSeeder::class);
        $rice = Food::where('fdc_id', 169757)->sole();
        $goals = app(SetGoals::class);
        $base = ['kcal_min' => 100, 'kcal_target' => 120, 'kcal_max' => 130, 'protein_min' => 2, 'protein_target' => 3, 'protein_max' => 4, 'water_ml' => 250];
        $goals->handle($this->user, ['effective_on' => '2025-12-01'] + $base);
        $goals->handle($this->user, ['effective_on' => '2026-01-07'] + $base);
        $goals->handle($this->user, ['effective_on' => '2026-01-07', 'kcal_min' => 200, 'kcal_target' => 210, 'kcal_max' => 220, 'water_ml' => 500] + $base);
        foreach (['2025-12-30' => 50, '2026-01-05' => 100, '2026-01-07' => 100, '2026-01-08' => 200] as $date => $amount) {
            $id = $this->postJson('/api/v1/meals', ['logged_on' => $date, 'slot' => 'lunch', 'request_uuid' => (string) Str::uuid(),
                'items' => [['food_id' => $rice->id, 'unit' => 'g', 'amount' => $amount]]])->assertCreated()->json('data.items.0.id');
        }
        $this->deleteJson('/api/v1/items/'.$id)->assertNoContent();
        foreach (['2026-01-05', '2026-01-07'] as $date) {
            $this->postJson('/api/v1/water', ['logged_on' => $date, 'volume_ml' => 250])->assertCreated();
        }
        $url = '/api/v1/reports?date=2026-01-06';
        $response = $this->getJson($url)->assertOk()->assertJsonPath('data.current.metrics.kcal.days', 2)
            ->assertJsonPath('data.current.metrics.kcal.average', 130)->assertJsonPath('data.current.metrics.kcal.total', 260)
            ->assertJsonPath('data.current.metrics.kcal.met', 1)->assertJsonPath('data.current.metrics.protein_g.met', 2)
            ->assertJsonPath('data.current.metrics.water_ml.met', 1)->assertJsonPath('data.differences.kcal', 65);
        foreach ($response->json('data.current.days') as $day) {
            $dashboard = $this->getJson('/api/v1/dashboard?date='.$day['date'])->json('data');
            foreach ($dashboard['totals'] as $key => $total) {
                $this->assertSame($dashboard['hasEntries'] ? $total : null, $day['values'][$key]);
            }
            $this->assertSame($dashboard['habits']['water_ml']['value'], $day['values']['water_ml']);
        }
        $this->actingAs($this->member())->getJson($url)->assertJsonPath('data.current.metrics.kcal.days', 0)->assertJsonPath('data.current.metrics.water_ml.days', 0);
    }

    public function test_independent_coverage_change_and_zero(): void
    {
        foreach (['2026-02-02' => 115, '2026-02-06' => 113.5] as $day => $kg) {
            $this->postJson('/api/v1/weights', ['logged_on' => $day, 'kg' => $kg])->assertCreated();
        }
        $this->postJson('/api/v1/measurements', ['logged_on' => '2026-02-03', 'waist_cm' => 99])->assertCreated();
        $this->postJson('/api/v1/habits', ['logged_on' => '2026-02-03', 'sleep_minutes' => 480, 'active_minutes' => 0])->assertCreated();
        $this->postJson('/api/v1/habits', ['logged_on' => '2026-02-04', 'active_minutes' => 60])->assertCreated();
        $this->get('/reports?date=2026-02-04&metric=active_minutes')->assertOk()->assertSee('data-trend')->assertSee('Vận động theo ngày');
        $this->getJson('/api/v1/reports?date=2026-02-04')->assertJsonPath('data.current.metrics.kg.change', -1.5)
            ->assertJsonPath('data.current.metrics.waist_cm.change', null)->assertJsonPath('data.current.metrics.sleep_minutes.days', 1)
            ->assertJsonPath('data.current.metrics.active_minutes.average', 30)->assertJsonPath('data.current.metrics.active_minutes.days', 2)
            ->assertJsonPath('data.current.metrics.sleep_minutes.average', 480);
    }

    public function test_finished_only_and_rest_day(): void
    {
        $this->seed(ExerciseSeeder::class);
        app(WorkoutSchedule::class)->template($this->user);
        $id = $this->postJson('/api/v1/workouts', ['workout_plan_id' => $this->user->workoutPlans()->first()->id])->json('data.id');
        $this->postJson('/api/v1/workouts/'.$id.'/sets', ['position' => 1, 'set_no' => 1, 'reps' => 8, 'load_kg' => 0, 'rest_seconds' => 0])->assertCreated();
        $this->getJson('/api/v1/reports')->assertJsonPath('data.current.sessions', 0);
        $this->postJson('/api/v1/workouts/'.$id.'/finish')->assertOk();
        $this->get('/habits')->assertOk()->assertSee('Đã hoàn tất');
        $this->travel(1)->day();
        $this->get('/habits')->assertOk()->assertSee('Ngày nghỉ theo lịch');
        $this->getJson('/api/v1/reports')->assertJsonPath('data.current.sessions', 1)->assertJsonPath('data.current.training_days', 1);
        $this->deleteJson('/api/v1/workouts/'.$id)->assertNoContent();
        $this->getJson('/api/v1/reports')->assertJsonPath('data.current.sessions', 0);
    }
}

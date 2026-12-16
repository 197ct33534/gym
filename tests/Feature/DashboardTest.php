<?php

namespace Tests\Feature;

use App\Actions\SetGoals;
use App\Models\Food;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 26, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_empty_day_and_missing_goals_are_explicit(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/profile');
        $this->actingAs($this->member())->get('/dashboard')->assertOk()->assertSee('Chưa ghi món nào')->assertSee('Chưa đặt mục tiêu');
        $this->getJson('/api/v1/dashboard')->assertJsonPath('data.hasEntries', false)->assertJsonPath('data.remaining.kcal', null)->assertJsonCount(3, 'data.slots');
    }

    public function test_total_uses_historical_target_local_date_and_only_active_lines(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(18, 0));
        $this->seed(FoodSeeder::class);
        $user = $this->member();
        $this->actingAs($user);
        $date = '2026-12-16';
        $goals = config('onboarding.goals');
        app(SetGoals::class)->handle($user, $goals + ['effective_on' => $date]);
        $goals['kcal_target'] = 2500;
        app(SetGoals::class)->handle($user, $goals + ['effective_on' => '2026-12-17']);
        $food = Food::where('fdc_id', 169757)->sole();
        foreach (['breakfast', 'lunch', 'dinner'] as $slot) {
            $line = $this->postJson('/api/v1/meals', ['logged_on' => $date, 'slot' => $slot, 'request_uuid' => (string) Str::uuid(), 'items' => [['food_id' => $food->id, 'amount' => 100, 'unit' => 'g']]])->assertCreated()->json('data.items.0.id');
        }
        $url = '/api/v1/dashboard';
        $this->getJson($url)->assertJsonPath('data.date', $date)->assertJsonPath('data.totals.kcal', 390)->assertJsonPath('data.remaining.kcal', 2010)->assertJsonPath('data.remaining.carbs_g', null)->assertJsonPath('data.totals.protein_g', 8.07);
        $this->get('/dashboard')->assertOk()->assertSee('Còn lại 2010 kcal');
        $this->patchJson('/api/v1/items/'.$line, ['amount' => 1800, 'unit' => 'g'])->assertOk();
        $this->getJson($url)->assertJsonPath('data.remaining.kcal', -200)->assertJsonPath('data.within.kcal', false);
        $this->get('/dashboard')->assertSee('Vượt mốc 200 kcal');
        $this->deleteJson('/api/v1/items/'.$line)->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.totals.kcal', 260);
        $this->getJson($url.'?date=2026-12-17')->assertJsonPath('data.remaining.kcal', 2500);
        $this->actingAs($this->member())->getJson($url)->assertJsonPath('data.hasEntries', false);
    }
}

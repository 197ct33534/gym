<?php

namespace Tests\Feature;

use App\Models\DailyGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 26, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_revisions_are_ordered_and_future_targets_do_not_change_today(): void
    {
        $user = $this->member();
        $this->actingAs($user)->get('/goals')->assertOk()->assertSee('Chưa có mục tiêu');
        $today = now($user->profile->timezone)->toDateString();
        $data = config('onboarding.goals') + ['effective_on' => $today];
        $this->postJson('/api/v1/goals', $data)->assertCreated()->assertJsonPath('data.revision', 1);
        $data['kcal_target'] = 2450;
        $this->postJson('/api/v1/goals', $data)->assertCreated()->assertJsonPath('data.revision', 2);
        $data['effective_on'] = now($user->profile->timezone)->addDay()->toDateString();
        $data['kcal_target'] = 2500;
        $this->postJson('/api/v1/goals', $data)->assertCreated()->assertJsonPath('data.revision', 1);
        $this->assertEquals(2450, DailyGoal::forDate($user, $today)->kcal_target);
        $this->assertEquals(2500, DailyGoal::forDate($user, $data['effective_on'])->kcal_target);
        $this->get('/goals')->assertOk()->assertSee('Bản 2');
        $this->getJson('/api/v1/goals')->assertJsonPath('meta.current.revision', 2)->assertJsonCount(3, 'data');
    }

    public function test_local_date_and_range_validation(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(18, 0));
        $this->actingAs($this->member());
        $data = config('onboarding.goals') + ['effective_on' => '2026-12-15'];
        $this->postJson('/api/v1/goals', array_merge($data, ['protein_target' => -1, 'kcal_min' => 2700, 'sleep_minutes' => 1441]))->assertJsonValidationErrors(['effective_on', 'kcal_target', 'protein_target', 'sleep_minutes']);
        $this->assertDatabaseCount('daily_goals', 0);
    }

    public function test_goals_are_private_and_require_a_profile(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/goals', [])->assertForbidden();
        $owner = $this->member();
        $data = config('onboarding.goals') + ['effective_on' => now($owner->profile->timezone)->toDateString()];
        $this->actingAs($owner)->postJson('/api/v1/goals', $data)->assertCreated();
        $other = $this->member();
        $this->assertFalse($other->can('view', $owner->goals()->sole()));
        $this->actingAs($other)->getJson('/api/v1/goals?user_id='.$owner->id)->assertJsonCount(0, 'data')->assertJsonPath('meta.current', null);
        $this->postJson('/api/v1/goals', $data + ['user_id' => $owner->id])->assertJsonValidationErrors('user_id');
    }
}

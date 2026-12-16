<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_independent_dates_and_unclipped_values(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->profile()->create(array_merge(config('onboarding.profile'), ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light', 'initial_kg' => 120, 'target_kg' => 90]));
        $url = '/api/v1/dashboard?date=';
        $this->getJson($url.'2026-01-01')->assertJsonPath('data.progress.percent', null)->assertJsonPath('data.progress.kg', null);
        foreach (['2026-01-01' => 123, '2026-01-02' => 105, '2026-01-04' => 87] as $date => $kg) {
            $user->weights()->create(['logged_on' => $date, 'kg' => $kg, 'timezone' => 'Asia/Ho_Chi_Minh']);
        }
        $user->measurements()->create(['logged_on' => '2026-01-03', 'waist_cm' => 98, 'timezone' => 'Asia/Ho_Chi_Minh']);
        $this->getJson($url.'2026-01-01')->assertJsonPath('data.progress.percent', -10)->assertJsonPath('data.progress.waist_cm', null);
        $this->getJson($url.'2026-01-03')->assertJsonPath('data.progress.percent', 50)->assertJsonPath('data.progress.weight_date', '2026-01-02')->assertJsonPath('data.progress.waist_date', '2026-01-03');
        $this->get('/dashboard?date=2026-01-04')->assertOk()->assertSee('110%')->assertSee('value="100" max="100"', false);
        $user->profile->update(['target_kg' => 120]);
        $this->getJson($url.'2026-01-04')->assertJsonPath('data.progress.percent', null)->assertJsonPath('data.progress.lost_kg', 33);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\WeightTrend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_windows_include_last_day_and_keep_missing_values_null(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($user);
        $end = now('Asia/Ho_Chi_Minh')->startOfDay();
        $date = $end->toDateString();
        foreach ([0, 6, 7, 29, 30, 89, 90] as $days) {
            $user->weights()->create(['timezone' => 'Asia/Ho_Chi_Minh', 'logged_on' => $end->copy()->subDays($days)->toDateString(), 'kg' => 100 + $days]);
        }
        $user->measurements()->create(['timezone' => 'Asia/Ho_Chi_Minh', 'logged_on' => $date, 'waist_cm' => 97.25]);
        foreach ([7 => 2, 30 => 4, 90 => 6] as $days => $count) {
            $series = app(WeightTrend::class)->range($user, $date, $days)['series'];
            $this->assertCount($days, $series['kg']['points']);
            $this->assertSame($count, $series['kg']['count']);
            $this->assertEquals(1 - $days, $series['kg']['change']);
            $this->assertNull($series['kg']['points'][$days - 2]['y']);
            $this->assertSame(97.25, $series['waist_cm']['points'][$days - 1]['y']);
            $this->assertNull($series['waist_cm']['change']);
            $this->get('/progress?days='.$days)->assertOk()->assertSee($date)->assertSee('data-trend');
        }
        $this->getJson('/progress?days=8')->assertJsonValidationErrors('days');
    }
}

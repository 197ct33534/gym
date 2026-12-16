<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_vietnamese_decimals_are_saved_and_displayed(): void
    {
        $this->actingAs(User::factory()->create());
        $profile = config('onboarding.profile') + ['age' => 27, 'activity_level' => 'light'];
        $profile['height_cm'] = '180,25';
        $this->patch('/profile', $profile)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('user_profiles', ['height_cm' => 180.25]);
        $this->get('/profile')->assertSee('180,25');
        $this->patch('/profile', ['target_kg' => '90,123'])->assertSessionHasErrors('target_kg');
    }

    public function test_profile_requires_verification(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->get('/profile')->assertRedirect('/email/verify');
    }

    public function test_profile_onboarding_validates_and_preserves_age_date(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertSee('Thiết lập');
        $this->patchJson('/api/v1/profile', ['initial_kg' => -2, 'timezone' => 'bad'])->assertJsonValidationErrors(['age', 'activity_level', 'initial_kg', 'timezone']);
        $data = config('onboarding.profile') + ['age' => 27, 'activity_level' => 'moderate'];
        $this->patchJson('/api/v1/profile', $data)->assertCreated()->assertJsonPath('data.age', 27);
        $date = now($data['timezone'])->toDateString();
        $this->travel(2)->days();
        $this->patchJson('/api/v1/profile', ['target_kg' => 85])->assertOk()->assertJsonPath('data.age_as_of', $date);
        $this->get('/profile')->assertOk()->assertSee('Lưu hồ sơ');
        $this->assertDatabaseCount('user_profiles', 1);
    }

    public function test_ownership_is_enforced(): void
    {
        $first = User::factory()->create();
        $profile = $first->profile()->create(config('onboarding.profile') + ['age' => 28, 'age_as_of' => today(), 'activity_level' => 'light']);
        $other = User::factory()->create();
        $this->assertFalse($other->can('update', $profile));
        $this->assertFalse($other->can('view', $profile));
        $this->actingAs($other)->getJson('/api/v1/profile?user_id='.$first->id)->assertNotFound();
        $this->patchJson('/api/v1/profile', ['user_id' => $first->id])->assertJsonValidationErrors('user_id');
        $this->assertSame(28, $profile->fresh()->age);
    }
}

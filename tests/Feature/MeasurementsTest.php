<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeasurementsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('UTC')->setDate(2026, 12, 15)->setTime(17, 5));
        $this->user = $this->member();
        $this->actingAs($this->user);
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 28, 'age_as_of' => today(), 'activity_level' => 'light']);

        return $user;
    }

    public function test_local_midnight_and_invalid_values(): void
    {
        $this->postJson('/api/v1/weights', ['logged_on' => '2026-12-16', 'kg' => 110.15])->assertCreated()->assertJsonPath('data.timezone', 'Asia/Ho_Chi_Minh');
        $this->postJson('/api/v1/weights', ['logged_on' => '2026-12-17', 'kg' => 0])->assertJsonValidationErrors(['logged_on', 'kg']);
        $this->postJson('/api/v1/measurements', ['logged_on' => '2026-12-16', 'waist_cm' => 1.234])->assertJsonValidationErrors('waist_cm');
        $this->getJson('/api/v1/weights?from=2026-12-16&to=2026-12-16')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/weights?from=2026-12-16&to=2026-12-14')->assertJsonValidationErrors('to');
    }

    public function test_separate_records_and_atomic_duplicate_protection(): void
    {
        $day = ['logged_on' => '2026-12-14'];
        $this->post('/progress', $day)->assertSessionHasErrors(['kg', 'waist_cm']);
        $this->post('/progress', $day + ['waist_cm' => 104])->assertRedirect();
        $this->post('/progress', $day + ['kg' => 109, 'waist_cm' => 103])->assertSessionHasErrors('waist_cm');
        $this->assertDatabaseCount('weight_logs', 0);
        $this->post('/progress', $day + ['kg' => 109, 'waist_cm' => null])->assertRedirect();
        $this->assertEquals(104, $this->user->measurements()->sole()->waist_cm);
        $this->assertEquals(109, $this->user->weights()->sole()->kg);
    }

    public function test_edit_move_delete_restore_and_no_overwrite(): void
    {
        $base = '/api/v1/weights';
        $day = ['logged_on' => '2026-12-14', 'kg' => 113];
        $id = $this->postJson($base, $day)->assertCreated()->json('data.id');
        $this->patchJson("$base/$id", ['kg' => 111])->assertOk();
        $this->getJson("$base/$id")->assertJsonPath('data.kg', '111.00');
        $this->deleteJson("$base/$id")->assertNoContent();
        $this->getJson("$base/$id")->assertNotFound();
        $this->postJson($base, $day)->assertCreated()->assertJsonPath('data.id', $id);
        $next = $this->postJson($base, ['logged_on' => '2026-12-15', 'kg' => 110])->json('data.id');
        $this->patchJson("$base/$next", ['logged_on' => '2026-12-14'])->assertJsonValidationErrors('kg');
        $this->deleteJson("$base/$id")->assertNoContent();
        $this->patchJson("$base/$next", ['logged_on' => '2026-12-14'])->assertOk()->assertJsonPath('data.kg', '110.00');
        $this->assertCount(1, $this->user->weights);
    }

    public function test_other_accounts_cannot_access_records(): void
    {
        $base = '/api/v1/measurements';
        $id = $this->postJson($base, ['logged_on' => '2026-12-15', 'waist_cm' => 106])->assertCreated()->json('data.id');
        $this->actingAs($this->member())->getJson($base)->assertJsonCount(0, 'data');
        $this->getJson("$base/$id")->assertNotFound();
        $this->patchJson("$base/$id", ['waist_cm' => 80])->assertNotFound();
        $this->deleteJson("$base/$id")->assertNotFound();
        $this->assertEquals(106, $this->user->measurements()->sole()->waist_cm);
    }
}

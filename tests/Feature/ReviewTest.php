<?php

namespace Tests\Feature;

use App\Actions\WorkoutSchedule;
use App\Models\User;
use Database\Seeders\ExerciseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['password' => 'before-2026']);
        $this->user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($this->user);
    }

    public function test_private_avatar_and_password(): void
    {
        Storage::fake('local');
        $this->postJson('/profile/avatar', ['avatar' => UploadedFile::fake()->create('note.txt')])->assertUnprocessable();
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('image.png')])->assertRedirect('/profile');
        $this->get('/profile/avatar')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->getJson('/api/v1/profile')->assertJsonMissingPath('data.avatar_path');
        $this->flushSession();
        $this->actingAs(User::factory()->create())->get('/profile/avatar')->assertNotFound();
        $this->flushSession();
        $this->actingAs($this->user->fresh());
        $input = ['password' => 'New-password-123', 'password_confirmation' => 'New-password-123'];
        $this->putJson('/profile/password', $input + ['current_password' => 'invalid'])->assertJsonValidationErrors('current_password');
        $this->put('/profile/password', $input + ['current_password' => 'before-2026'])->assertRedirect('/profile');
        $this->assertTrue(Hash::check($input['password'], $this->user->refresh()->password));
    }

    public function test_display_units_do_not_modify_measurements(): void
    {
        $this->patchJson('/api/v1/profile', ['body_units' => 'invalid'])->assertUnprocessable();
        $this->patchJson('/api/v1/profile', ['body_units' => 'imperial'])->assertOk();
        $this->post('/progress', ['logged_on' => today()->toDateString(), 'kg' => 100, 'waist_cm' => 101.6])->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('220.46 lb');
        $this->get('/progress')->assertOk()->assertSee('40 in');
        $this->get('/reports?metric=kg')->assertOk()->assertSee('220.46 lb');
        $this->assertDatabaseHas('weight_logs', ['kg' => 100]);
    }

    public function test_previous_day_and_active_plan_dates(): void
    {
        $this->seed(ExerciseSeeder::class);
        app(WorkoutSchedule::class)->template($this->user);
        $today = now($this->user->profile->timezone);
        $this->get('/dashboard?date='.$today->copy()->subDay()->toDateString())->assertOk()->assertSee('Lịch tiếp theo áp dụng từ '.$today->format('d/m/Y'));
        $this->get('/workout-plans')->assertOk()->assertSee('Áp dụng từ '.$today->format('d/m/Y'))->assertSee('data-confirm', false);
    }

    public function test_disabled_ai_and_missing_page(): void
    {
        config(['services.openai.key' => null]);
        $this->get('/conversations')->assertOk()->assertDontSee('Hỏi mới')->assertSee('hiện chưa khả dụng');
        $this->get('/recognitions')->assertOk()->assertDontSee('API_KEY')->assertSee('ghi món thủ công');
        config(['app.debug' => false]);
        $this->get('/missing-page')->assertNotFound()->assertSee('Quay về trang chủ');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_verification_logout_and_login(): void
    {
        Notification::fake();
        foreach (['login', 'register', 'forgot-password'] as $page) {
            $this->get('/'.$page)->assertOk();
        }
        $data = ['name' => 'An', 'email' => 'an@example.test', 'password' => 'Example-123', 'password_confirmation' => 'Example-123'];
        $this->post('/register', $data)->assertRedirect('/profile');
        $user = User::sole();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/email/verify')->assertOk();
        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link.'x')->assertForbidden();
        $this->get($link)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->post('/logout');
        $this->assertGuest();
        $this->post('/register', $data)->assertSessionHasErrors('email');
        $this->post('/login', $data)->assertRedirect('/profile');
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_link_is_single_use_and_expires(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $this->get('/reset-password/'.$token)->assertOk();
        $data = ['email' => $user->email, 'token' => $token, 'password' => 'New-password-9', 'password_confirmation' => 'New-password-9'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $data['token'] = app('auth.password.broker')->createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_reset_request_does_not_disclose_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        foreach ([$user->email, 'nobody@example.test', $user->email] as $email) {
            $this->postJson('/forgot-password', compact('email'))->assertOk()->assertExactJson(['message' => __('passwords.sent')]);
        }
    }

    public function test_login_throttles_failed_attempts(): void
    {
        for ($n = 0; $n < 6; $n++) {
            $response = $this->postJson('/login', ['email' => 'missing@example.test', 'password' => 'bad']);
        }
        $response->assertStatus(429);
    }
}

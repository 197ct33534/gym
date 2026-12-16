<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\PrivateResetLinkResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PrivateResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        foreach ([
            'loginView' => 'login', 'registerView' => 'register',
            'requestPasswordResetLinkView' => 'forgot',
            'resetPasswordView' => 'reset', 'verifyEmailView' => 'verify',
            'confirmPasswordView' => 'confirm',
        ] as $method => $screen) {
            Fortify::$method(fn () => view('auth.form', ['screen' => $screen]));
        }

        RateLimiter::for('identity', fn (Request $request) => Limit::perMinute(30)->by('identity:'.$request->ip()));
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));
    }
}

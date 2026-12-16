<?php

namespace App\Providers;

use App\Services\BodyUnits;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['components.progress-card', 'livewire.measurements', 'reports'], function ($view) {
            $view->with('units', new BodyUnits(auth()->user()?->profile?->body_units === 'imperial'));
        });
    }
}

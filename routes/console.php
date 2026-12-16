<?php

use App\Actions\DiscardRecognition;
use App\Models\Recognition;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::call(function () {
    Recognition::whereNotNull('image_path')->where('expires_at', '<=', now())->eachById(fn ($draft) => app(DiscardRecognition::class)->handle($draft->id, true));
})->name('recognitions:cleanup')->everyFiveMinutes();

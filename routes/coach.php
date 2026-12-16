<?php

use App\Http\Controllers\CoachController;
use Illuminate\Support\Facades\Route;

Route::prefix('conversations')->controller(CoachController::class)->where(['id' => '[1-9][0-9]*'])->group(function () {
    foreach (['/', '{id}/messages'] as $path) {
        Route::get($path, 'index');
        Route::post($path, 'ask')->middleware('throttle:5,1,fit90-ai');
    }
    Route::delete('{id}', 'destroy');
});

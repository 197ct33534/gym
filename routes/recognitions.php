<?php

use App\Http\Controllers\RecognitionController;
use Illuminate\Support\Facades\Route;

Route::prefix('recognitions')->controller(RecognitionController::class)->where(['id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store')->middleware('throttle:5,1,fit90-ai');
    Route::get('{id}', 'show');
    Route::get('{id}/photo', 'photo');
    Route::patch('{id}', 'review');
    Route::post('{id}/confirm', 'confirm');
    Route::delete('{id}', 'destroy');
});

<?php

use App\Http\Controllers\HabitController;
use Illuminate\Support\Facades\Route;

Route::controller(HabitController::class)->where(['kind' => 'water|habits', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('{kind}', 'index');
    Route::get('{kind}/{id}', 'show');
    Route::post('{kind}', 'save');
    Route::patch('{kind}/{id}', 'save');
    Route::delete('{kind}/{id}', 'destroy');
});

<?php

use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\WorkoutController;
use App\Http\Controllers\WorkoutPlanController;
use Illuminate\Support\Facades\Route;

Route::controller(WorkoutController::class)->prefix('workouts')->where(['id' => '[0-9]+', 'setId' => '[0-9]+'])->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'start');
    Route::get('{id}', 'show');
    Route::delete('{id}', 'remove');
    Route::post('{id}/finish', 'finish');
    Route::get('{id}/sets', 'sets');
    Route::post('{id}/sets', 'record');
    Route::patch('{id}/sets/{setId}', 'record');
    Route::delete('{id}/sets/{setId}', 'remove');
});

Route::get('exercises', [ExerciseController::class, 'index']);
Route::post('exercises', [ExerciseController::class, 'save']);
Route::get('exercises/{id}', [ExerciseController::class, 'show'])->whereNumber('id');
Route::put('exercises/{id}', [ExerciseController::class, 'save'])->whereNumber('id');
Route::delete('exercises/{id}', [ExerciseController::class, 'destroy'])->whereNumber('id');
Route::get('workout-plans', [WorkoutPlanController::class, 'index']);
Route::post('workout-plans', [WorkoutPlanController::class, 'save']);
Route::get('workout-plans/{id}', [WorkoutPlanController::class, 'show'])->whereNumber('id');
Route::put('workout-plans/{id}', [WorkoutPlanController::class, 'save'])->whereNumber('id');
Route::delete('workout-plans/{id}', [WorkoutPlanController::class, 'destroy'])->whereNumber('id');

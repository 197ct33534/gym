<?php

use App\Http\Controllers\CopyMealController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\PlanItemController;
use App\Http\Controllers\ShoppingController;
use Illuminate\Support\Facades\Route;

Route::prefix('meal-plans')->where(['plan' => '[1-9][0-9]*', 'item' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', [MealPlanController::class, 'index']);
    Route::post('/', [MealPlanController::class, 'save']);
    Route::post('{plan}/copy-to-diary', [CopyMealController::class, 'store']);
    Route::get('{plan}/shopping', [ShoppingController::class, 'index']);
    Route::put('{plan}/shopping', [ShoppingController::class, 'check']);
    Route::get('{plan}', [MealPlanController::class, 'show']);
    Route::patch('{plan}', [MealPlanController::class, 'save']);
    Route::delete('{plan}', [MealPlanController::class, 'destroy']);
    Route::get('{plan}/items/{item?}', [PlanItemController::class, 'index']);
    Route::post('{plan}/items', [PlanItemController::class, 'save']);
    Route::patch('{plan}/items/{item}', [PlanItemController::class, 'save']);
    Route::delete('{plan}/items/{item}', [PlanItemController::class, 'destroy']);
});

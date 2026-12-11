<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::apiResource('pets', PetController::class)->only(['index', 'show']);
Route::get('/company', [CompanyController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::match(['put', 'post'], '/company', [CompanyController::class, 'update']);

    Route::apiResource('users', UserController::class)->except(['show']);
    Route::apiResource('pets', PetController::class)->except(['index', 'show']);
});
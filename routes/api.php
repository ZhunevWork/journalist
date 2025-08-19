<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\AccreditationController;
use App\Http\Controllers\Api\ModerationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;

/**
 * API маршруты приложения.
 * Группа маршрутов с префиксом /api для аутентификации и управления ресурсами.
 */

// Группа маршрутов аутентификации
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    
    // Защищенные маршруты
    Route::middleware('jwt.auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
    
    // Отдельный маршрут для обновления токена (без middleware)
    Route::post('refresh', [AuthController::class, 'refresh']);
});

// Защищенные API маршруты
Route::middleware('jwt.auth')->group(function () {
    
    // Профили
    Route::apiResource('profiles', ProfileController::class);
    
    // События
    Route::apiResource('events', EventController::class);
    
    // Аккредитации
    Route::apiResource('accreditations', AccreditationController::class);
    
    // Модерации
    Route::apiResource('moderations', ModerationController::class);
    
    // Уведомления
    Route::apiResource('notifications', NotificationController::class);

    // Пользователи
    Route::apiResource('users', UserController::class)->only(['index', 'show', 'update', 'destroy']);
});
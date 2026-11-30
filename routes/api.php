<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LaneController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API (v1)
|--------------------------------------------------------------------------
| Stateless JSON API protected by Sanctum bearer tokens. Every endpoint
| answers with the same envelope: { data, meta? } or { message, errors? }.
*/

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::patch('/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy']);
    Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'advance']);
    Route::get('/shipments/{shipment}/tracking', [ShipmentController::class, 'tracking']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking']);
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'addException']);

    Route::get('/exceptions', [ExceptionController::class, 'index']);
    Route::get('/exceptions/{exception}', [ExceptionController::class, 'show']);
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update']);
    Route::put('/exceptions/{exception}', [ExceptionController::class, 'update']);

    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::get('/carriers/{carrier}', [CarrierController::class, 'show']);

    Route::get('/locations', [LocationController::class, 'index']);
    Route::get('/locations/{location}', [LocationController::class, 'show']);

    Route::get('/lanes', [LaneController::class, 'index']);
    Route::get('/lanes/{lane}', [LaneController::class, 'show']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

    Route::get('/weather/current', [WeatherController::class, 'current']);
    Route::get('/geocode', [WeatherController::class, 'geocode']);

    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store']);
        Route::put('/carriers/{carrier}', [CarrierController::class, 'update']);
        Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy']);

        Route::post('/locations', [LocationController::class, 'store']);
        Route::put('/locations/{location}', [LocationController::class, 'update']);
        Route::delete('/locations/{location}', [LocationController::class, 'destroy']);

        Route::put('/lanes/{lane}', [LaneController::class, 'update']);
        Route::patch('/lanes/{lane}', [LaneController::class, 'update']);
    });
});

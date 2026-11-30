<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CarrierController as AdminCarrierController;
use App\Http\Controllers\Admin\LaneController as AdminLaneController;
use App\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])
        ->whereNumber('shipment')->name('shipments.show');

    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
            ->whereNumber('shipment')->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::post('/shipments/{shipment}/advance', [ShipmentController::class, 'advance'])->name('shipments.advance');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])->name('shipments.tracking');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'addException'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/weather/current', [\App\Http\Controllers\Api\WeatherController::class, 'current'])->name('weather.current');
    Route::get('/geocode', [\App\Http\Controllers\Api\WeatherController::class, 'geocode'])->name('geocode.search');

    Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('api.docs');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/carriers', [AdminCarrierController::class, 'index'])->name('carriers.index');
        Route::post('/carriers', [AdminCarrierController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [AdminCarrierController::class, 'update'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [AdminCarrierController::class, 'destroy'])->name('carriers.destroy');

        Route::get('/locations', [AdminLocationController::class, 'index'])->name('locations.index');
        Route::post('/locations', [AdminLocationController::class, 'store'])->name('locations.store');
        Route::put('/locations/{location}', [AdminLocationController::class, 'update'])->name('locations.update');
        Route::delete('/locations/{location}', [AdminLocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('/lanes', [AdminLaneController::class, 'index'])->name('lanes.index');
        Route::put('/lanes/{lane}', [AdminLaneController::class, 'update'])->name('lanes.update');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    });
});

<?php

use App\Http\Controllers\Api\V1\Admin\Admins\AdminsController;
use App\Http\Controllers\Api\V1\Admin\Auth\AuthController;
use App\Http\Controllers\Api\V1\Admin\Booking\BookingController;
use App\Http\Controllers\Api\V1\Admin\Clinic\ClinicController;
use App\Http\Controllers\Api\V1\Admin\GroupedNotifications\GroupedNotificationController;
use App\Http\Controllers\Api\V1\Admin\Notifications\NotificationController;
use App\Http\Controllers\Api\V1\Admin\Roles\RoleController;
use App\Http\Controllers\Api\V1\Admin\Settings\SettingsController;
use App\Http\Controllers\Api\V1\Admin\UnavailableDate\UnavailableDateController;
use App\Http\Controllers\Api\V1\Admin\UnavailableSlot\UnavailableSlotController;
use App\Http\Controllers\Api\V1\Admin\Users\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')
    ->name('auth.')
    ->group(function () {
        Route::post('login', [AuthController::class, 'login'])
            ->name('login');

        Route::middleware('auth:admin')
            ->group(function () {
                Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            });
    });

Route::middleware('auth:admin')
    ->name('clinics.')
    ->group(function () {
        Route::apiResource('clinics', ClinicController::class)
            ->except('show')
            ->middlewareFor('index', 'can:show clinics')
            ->middlewareFor('store', 'can:create clinic')
            ->middlewareFor('update', 'can:update clinic')
            ->middlewareFor('destroy', 'can:delete clinic');
    });

Route::middleware('auth:admin')
    ->name('roles.')
    ->group(function () {
        Route::get('roles/list', [RoleController::class, 'list'])
            ->middleware('can:show roles')
            ->name('list');

        Route::apiResource('roles', RoleController::class)
            ->except('show')
            ->middlewareFor('index', 'can:show roles')
            ->middlewareFor('store', 'can:create role')
            ->middlewareFor('update', 'can:update role')
            ->middlewareFor('destroy', 'can:delete role');
    });

Route::middleware('auth:admin')
    ->prefix('booking-calendar')
    ->name('booking-calendar.')
    ->group(function () {
        Route::get('/', [UnavailableDateController::class, 'index'])
            ->middleware('can:update booking calender')
            ->name('index');
        Route::get('{date}', [UnavailableDateController::class, 'show'])
            ->where('date', '\d{4}-\d{2}-\d{2}')
            ->middleware('can:update booking calender')
            ->name('show');
        Route::post('/', [UnavailableDateController::class, 'toggle'])
            ->middleware('can:update booking calender')
            ->name('toggle');
    });

Route::middleware('auth:admin')
    ->prefix('unavailable-slots')
    ->name('unavailable-slots.')
    ->group(function () {
        Route::post('/', [UnavailableSlotController::class, 'toggle'])
            ->middleware('can:update booking calender')
            ->name('toggle');
    });

Route::middleware('auth:admin')
    ->prefix('settings')
    ->name('settings.')
    ->group(function () {
        Route::post('/', [SettingsController::class, 'store'])
            ->middleware('can:update settings')
            ->name('store');
    });

Route::middleware('auth:admin')
    ->prefix('bookings')
    ->name('bookings.')
    ->group(function () {
        Route::get('/', [BookingController::class, 'index'])
            ->middleware('can:show bookings')
            ->name('index');

        Route::get('{booking}', [BookingController::class, 'show'])
            ->middleware('can:view booking')
            ->name('show');
    });

Route::middleware('auth:admin')
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function () {
        Route::get('/', [NotificationController::class, 'index'])
            ->middleware('can:show notification')
            ->name('index');

        Route::get('{notification}', [NotificationController::class, 'show'])
            ->middleware('can:show notification')
            ->name('show');

        Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])
            ->middleware('can:show notification')
            ->name('read-all');

        Route::patch('{notification}/read', [NotificationController::class, 'markAsRead'])
            ->middleware('can:update,notification')
            ->name('read');
    });

Route::middleware('auth:admin')
    ->prefix('grouped-notifications')
    ->name('grouped-notifications.')
    ->group(function () {
        Route::get('/', [GroupedNotificationController::class, 'index'])
            ->middleware('can:show grouped notification')
            ->name('index');

        Route::post('/', [GroupedNotificationController::class, 'store'])
            ->middleware('can:create grouped notification')
            ->name('store');
    });

Route::middleware('auth:admin')
    ->name('admins.')
    ->group(function () {
        Route::apiResource('admins', AdminsController::class)
            ->except('show')
            ->middlewareFor('index', 'can:show admins')
            ->middlewareFor('store', 'can:create admin')
            ->middlewareFor('update', 'can:update admin')
            ->middlewareFor('destroy', 'can:delete admin');
    });

Route::middleware('auth:admin')
    ->name('users.')
    ->group(function () {
        Route::apiResource('users', UsersController::class)
            ->middlewareFor('index', 'can:show users')
            ->middlewareFor('show', 'can:view user')
            ->middlewareFor('store', 'can:create user')
            ->middlewareFor('update', 'can:update user')
            ->middlewareFor('destroy', 'can:delete user');
    });

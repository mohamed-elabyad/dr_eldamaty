<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;
use App\Http\Controllers\Api\V1\Auth\VerifyEmailController;
use App\Http\Controllers\Api\V1\Booking\BookingController;
use App\Http\Controllers\Api\V1\FcmTokens\FcmTokenController;
use App\Http\Controllers\Api\V1\Notifications\NotificationController;
use App\Http\Controllers\Api\V1\Stripe\CheckoutController;
use App\Http\Controllers\Api\V1\Stripe\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')
    ->name('auth.')
    ->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])
            ->name('login');

        Route::prefix('password')
            ->name('password.')
            ->group(function () {
                Route::post('send-otp', [PasswordController::class, 'sendOtp'])
                    ->name('send-otp');

                Route::post('resend-otp', [PasswordController::class, 'sendOtp'])
                    ->name('resend-otp');

                Route::post('verify-otp', [PasswordController::class, 'verifyOtp'])
                    ->name('verify-otp');

                Route::post('reset', [PasswordController::class, 'resetPassword'])
                    ->name('reset');
            });

        Route::prefix('email')
            ->name('email.')
            ->group(function () {
                Route::post('resend-otp', [VerifyEmailController::class, 'resendOtp'])
                    ->name('resend-otp');

                Route::post('verify', [VerifyEmailController::class, 'verifyEmail'])
                    ->name('verify');
            });

        Route::middleware('auth:sanctum')
            ->group(function () {
                Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            });
    });

Route::middleware('auth:sanctum')
    ->prefix('bookings')
    ->name('bookings.')
    ->group(function () {
        Route::post('available-slots', [BookingController::class, 'availableSlots'])
            ->name('available-slots');

        Route::get('/', [BookingController::class, 'index'])
            ->name('index');

        Route::post('/', [BookingController::class, 'store'])
            ->name('store');

        Route::patch('{booking}/cancel', [BookingController::class, 'cancel'])
            ->middleware('can:cancel,booking')
            ->name('cancel');
    });

Route::get('payment/success', [CheckoutController::class, 'success'])
    ->name('stripe.success');

Route::get('payment/cancel', [CheckoutController::class, 'cancel'])
    ->name('stripe.cancel');

Route::post('stripe/webhook', [WebhookController::class, 'handle'])
    ->name('stripe.webhook');

Route::middleware('auth:sanctum,admin')->group(function () {
    Route::post('/fcm-tokens', [FcmTokenController::class, 'store']);
    Route::patch('/fcm-tokens/locale', [FcmTokenController::class, 'updateLocale']);
});

Route::prefix('notifications')
    ->name('notifications.')
    ->group(function () {
        Route::middleware('auth:sanctum')
            ->group(function () {
                Route::get('/', [NotificationController::class, 'index'])
                    ->name('index');

                Route::get('{notification}', [NotificationController::class, 'show'])
                    ->middleware('can:view,notification')
                    ->name('show');

                Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])
                    ->name('read-all');

                Route::patch('{notification}/read', [NotificationController::class, 'markAsRead'])
                    ->middleware('can:update,notification')
                    ->name('read');
            });
    });

Route::prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/api/v1/admin/routes.php'));

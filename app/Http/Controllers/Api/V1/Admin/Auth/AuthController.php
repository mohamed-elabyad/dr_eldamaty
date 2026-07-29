<?php

namespace App\Http\Controllers\Api\V1\Admin\Auth;

use App\Exceptions\ThrottleRequestsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Auth\LoginRequest;
use App\Models\Admin;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $email = $request->str('email')->lower()->toString();
        $key = "login:$email";

        if (RateLimiter::tooManyAttempts($key, maxAttempts: 5)) {
            throw ThrottleRequestsException::new(
                statusCode: Response::HTTP_TOO_MANY_REQUESTS,
                message: 'Too Many Attempts..',
                description: 'Too many login attempts. Please try again in a minute.',
            );
        }

        $admin = Admin::query()->whereEmail($request->str('email')->toString())->first();

        if (! $admin || ! Hash::check($request->str('password')->toString(), $admin->password)) {
            RateLimiter::hit($key, decaySeconds: 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $admin->is_active) {
            return CustomJsonResponse::exception(
                message: __('auth.account_inactive'),
                description: __('auth.account_inactive'),
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        RateLimiter::clear($key);

        $accessToken = $admin->createToken(
            name: 'auth',
            expiresAt: now()->addDay(),
        );

        return CustomJsonResponse::success(
            message: __('auth.login.success'),
            data: [
                'admin' => $admin->toResource(),
                'token' => $accessToken->plainTextToken,
            ]
        );
    }

    public function logout(Request $request)
    {
        $admin = $request->user('admin');

        $admin->currentAccessToken()->delete();

        return CustomJsonResponse::success(
            statusCode: Response::HTTP_NO_CONTENT
        );
    }
}

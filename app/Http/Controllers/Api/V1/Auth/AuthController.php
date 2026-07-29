<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpTypeEnum;
use App\Exceptions\ThrottleRequestsException;
use App\Http\Controllers\Api\V1\ApiBaseController;
use App\Http\Requests\V1\Auth\LoginRequest;
use App\Http\Requests\V1\Auth\RegisterRequest;
use App\Mail\OtpMail;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends ApiBaseController
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {
        return parent::__construct();
    }

    public function register(RegisterRequest $request)
    {
        $user_data = $request->safe()->except('image');

        $user = $this->userRepository->create($user_data);

        if ($request->hasFile('image')) {
            $user
                ->addMedia($request->file('image'))
                ->toMediaCollection('user_profile');
        }

        Mail::to($user->email)->send(new OtpMail($user->createOtp(OtpTypeEnum::VERIFY_EMAIL)));

        return CustomJsonResponse::success(
            message: __('auth.register'),
            data: [
                'user' => $user->toResource(),
            ],
            statusCode: Response::HTTP_CREATED
        );
    }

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

        $user = $this->userRepository->findByEmail($request->email);

        if (! $user || ! Hash::check($request->str('password')->toString(), $user->password)) {
            RateLimiter::hit($key, decaySeconds: 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            return CustomJsonResponse::exception(
                message: __('auth.account_inactive'),
                description: __('auth.account_inactive'),
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        RateLimiter::clear($key);

        $accessToken = $user->createToken(
            name: 'auth',
            expiresAt: now()->addDay(),
        );

        return CustomJsonResponse::success(
            message: __('auth.login.success'),
            data: [
                'user' => $user->toResource(),
                'token' => $accessToken->plainTextToken,
            ]
        );
    }

    /**
     * @property-read User $authUser
     */
    public function logout(Request $request)
    {
        $this->authUser->currentAccessToken()->delete();

        return CustomJsonResponse::success(
            statusCode: Response::HTTP_NO_CONTENT
        );
    }
}

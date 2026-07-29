<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpTypeEnum;
use App\Exceptions\ThrottleRequestsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\V1\Auth\SendPasswordResetOtpRequest;
use App\Http\Requests\V1\Auth\VerifyOtpRequest;
use App\Mail\OtpMail;
use App\Repositories\UserRepository;
use App\Responses\CustomJsonResponse;
use App\Services\V1\OtpCodeService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class PasswordController extends Controller
{
    public function __construct(
        private readonly OtpCodeService $otpCodeService,
        private readonly UserRepository $userRepository
    ) {}

    public function sendOtp(SendPasswordResetOtpRequest $request)
    {
        $email = $request->str('email')->lower()->toString();

        $this->otpCodeService->enforceSendLimit($email);

        $user = $this->userRepository->findByEmail($email);

        Mail::to($user->email)->send(new OtpMail($user->createOtp(OtpTypeEnum::RESET_PASSWORD)));

        return CustomJsonResponse::success(
            message: __('auth.otp.sent'),
        );
    }

    public function verifyOtp(VerifyOtpRequest $request)
    {
        $email = $request->str('email')->lower()->toString();

        $this->otpCodeService->enforceVerifyLimit($email);

        $otpCode = $this->otpCodeService->verify(
            $request->email,
            $request->otp,
            OtpTypeEnum::RESET_PASSWORD,
        );

        return CustomJsonResponse::success(
            message: __('auth.otp.success'),
        );
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $email = $request->str('email')->lower()->toString();
        $key = "reset-password:{$email}";

        if (RateLimiter::tooManyAttempts($key, maxAttempts: 5)) {
            throw ThrottleRequestsException::new(
                statusCode: Response::HTTP_TOO_MANY_REQUESTS,
                message: 'Too Many Attempts..',
                description: 'Too many password reset attempts. Please try again in a minute.',
            );
        }

        RateLimiter::hit($key, decaySeconds: 60);

        $otpCode = $this->otpCodeService->verify(
            $email,
            $request->str('otp')->toString(),
            OtpTypeEnum::RESET_PASSWORD,
        );

        $user = $this->userRepository->findByEmail($email);

        if (! $user->is_active) {
            return CustomJsonResponse::exception(
                message: __('auth.account_inactive'),
                description: __('auth.account_inactive'),
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        $user->update([
            'password' => Hash::make($request->str('password')->toString()),
        ]);

        $user->otpCode()->delete();
        $user->tokens()->delete();

        $accessToken = $user->createToken(name: 'auth', expiresAt: now()->addDay());

        return CustomJsonResponse::success(
            message: __('auth.reset_password'),
            data: [
                'user' => $user->toResource(),
                'token' => $accessToken->plainTextToken,
            ]
        );
    }
}

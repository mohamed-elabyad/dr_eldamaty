<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Auth\ResendEmailVerificationOtpRequest;
use App\Http\Requests\V1\Auth\VerifyEmailRequest;
use App\Mail\OtpMail;
use App\Repositories\UserRepository;
use App\Responses\CustomJsonResponse;
use App\Services\V1\OtpCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailController extends Controller
{
    public function __construct(
        private readonly OtpCodeService $otpCodeService,
        private readonly UserRepository $userRepository
    ) {}

    public function resendOtp(ResendEmailVerificationOtpRequest $request)
    {
        $email = $request->str('email')->lower()->toString();

        $this->otpCodeService->enforceSendLimit($email);

        $user = $this->userRepository->findByEmail($email);

        if ($user->hasVerifiedEmail()) {
            return CustomJsonResponse::exception(
                message: __('validation.email_already_verified'),
                description: __('validation.email_already_verified'),
                statusCode: Response::HTTP_CONFLICT,
            );
        }

        Mail::to($user->email)->send(
            new OtpMail($user->createOtp(OtpTypeEnum::VERIFY_EMAIL))
        );

        return CustomJsonResponse::success(
            message: __('auth.otp.sent'),
        );
    }

    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $email = $request->str('email')->lower()->toString();

        $this->otpCodeService->enforceVerifyLimit($email);

        $otpCode = $this->otpCodeService->verify(
            $request->str('email')->toString(),
            $request->str('otp')->toString(),
            OtpTypeEnum::VERIFY_EMAIL,
        );

        $user = $this->userRepository->findByEmail($email);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $user->otpCode()->delete();

        $accessToken = $user
            ->createToken(
                name: 'auth',
                expiresAt: now()->addDay()
            );

        return CustomJsonResponse::success(
            message: __('auth.otp.success'),
            data: [
                'user' => $user->toResource(),
                'token' => $accessToken->plainTextToken,
            ]
        );
    }
}

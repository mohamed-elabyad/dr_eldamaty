<?php

namespace App\Services\V1;

use App\Enums\OtpTypeEnum;
use App\Exceptions\InvalidOtpException;
use App\Exceptions\ThrottleRequestsException;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class OtpCodeService
{
    private const int SEND_PER_MINUTE = 1;

    private const int SEND_MINUTE_DECAY = 60;

    private const int SEND_PER_HOUR = 5;

    private const int SEND_HOUR_DECAY = 3600;

    private const int VERIFY_MAX = 3;

    private const int VERIFY_DECAY = 7200;

    public function enforceSendLimit(string $email): void
    {
        $this->throttle(
            key: $this->sendMinuteKey($email),
            max: self::SEND_PER_MINUTE,
            decay: self::SEND_MINUTE_DECAY,
            description: 'You can only make one request per minute.',
        );

        $this->throttle(
            key: $this->sendHourKey($email),
            max: self::SEND_PER_HOUR,
            decay: self::SEND_HOUR_DECAY,
            description: 'Maximum resend attempts reached. Please try again in 1 hour.',
        );
    }

    public function enforceVerifyLimit(string $email): void
    {
        $this->throttle(
            key: $this->verifyKey($email),
            max: self::VERIFY_MAX,
            decay: self::VERIFY_DECAY,
            description: 'Too many verification attempts. Please try again later.',
        );
    }

    public function findByEmailAndType(string $email, OtpTypeEnum $type): ?OtpCode
    {
        return OtpCode::query()
            ->where('email', $email)
            ->where('type', $type)
            ->first();
    }

    public function verify(string $email, string $otp, OtpTypeEnum $type): OtpCode
    {
        $otpCode = $this->findByEmailAndType($email, $type);

        throw_if(
            condition: is_null($otpCode) || $otpCode->isInvalid(),
            exception: InvalidOtpException::new(
                statusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
                message: 'Invalid Code',
            )
        );

        if (! Hash::check($otp, $otpCode->otp)) {
            $otpCode->increment('attempts');

            throw InvalidOtpException::new(
                statusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
                message: 'Invalid Code',
            );
        }

        return $otpCode;
    }

    private function throttle(string $key, int $max, int $decay, string $description): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ThrottleRequestsException::new(
                statusCode: Response::HTTP_TOO_MANY_REQUESTS,
                message: 'Too Many Attempts..',
                description: $description,
            );
        }

        RateLimiter::hit($key, $decay);
    }

    private function sendMinuteKey(string $email): string
    {
        return "otp:send:minute:{$email}";
    }

    private function sendHourKey(string $email): string
    {
        return "otp:send:hour:{$email}";
    }

    private function verifyKey(string $email): string
    {
        return "otp:verify:{$email}";
    }
}

<?php

namespace App\Traits;

use App\Enums\OtpTypeEnum;
use App\Models\OtpCode;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait InteractsWithOtp
{
    public function otpCode(): HasOne
    {
        return $this->hasOne(OtpCode::class, 'email', 'email');
    }

    public function createOtp(OtpTypeEnum $type, int $expiringInMinutes = 10): string
    {
        $this->otpCode()->delete();

        $code = app()->isProduction() ? sprintf('%04d', mt_rand(1, 9999)) : '1234';

        $this->otpCode()
            ->create([
                'otp' => $code,
                'type' => $type,
                'expires_at' => now()->addMinutes($expiringInMinutes),
            ]);

        return $code;
    }
}

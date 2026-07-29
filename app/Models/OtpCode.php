<?php

namespace App\Models;

use App\Enums\OtpTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpCode extends Model
{
    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    public function isInvalid(): bool
    {
        return $this->attempts >= 3 || $this->expires_at->isBefore(now());
    }

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'otp' => 'hashed',
            'type' => OtpTypeEnum::class,
        ];
    }
}

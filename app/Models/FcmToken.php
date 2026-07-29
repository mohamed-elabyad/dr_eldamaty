<?php

namespace App\Models;

use App\Enums\PlatformEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Laravel\Sanctum\PersonalAccessToken;

class FcmToken extends Model
{
    protected $fillable = [
        'tokenable_id',
        'tokenable_type',
        'personal_access_token_id',
        'device_id',
        'token',
        'platform',
        'locale',
    ];

    public function tokenable(): MorphTo
    {
        return $this->morphTo();
    }

    public function personalAccessToken(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class);
    }

    protected function casts(): array
    {
        return [
            'platform' => PlatformEnum::class,
        ];
    }
}

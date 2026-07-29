<?php

namespace App\Traits;

use App\Models\FcmToken;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasFcmTokens
{
    public function fcmTokens(): MorphMany
    {
        return $this->morphMany(FcmToken::class, 'tokenable');
    }

    public function routeNotificationForFcm(): array
    {
        return $this->fcmTokens()->pluck('token')->all();
    }
}

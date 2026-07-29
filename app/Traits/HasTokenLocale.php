<?php

namespace App\Traits;

trait HasTokenLocale
{
    public function preferredLocale(): string
    {
        $currentToken = $this->currentAccessToken();

        $locale = $currentToken
            ? $this->fcmTokens()->where('personal_access_token_id', $currentToken->id)->value('locale')
            : $this->fcmTokens()->latest('updated_at')->value('locale');

        return $locale ?? config('app.locale');
    }
}

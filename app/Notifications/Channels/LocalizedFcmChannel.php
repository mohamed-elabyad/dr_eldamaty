<?php

namespace App\Notifications\Channels;

use App\Traits\InteractsWithFcmMulticast;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class LocalizedFcmChannel
{
    use InteractsWithFcmMulticast;

    /**
     * Send the given notification, grouping device tokens by locale so each
     * group receives a message built for its own locale.
     */
    public function send(mixed $notifiable, Notification $notification): ?Collection
    {
        $tokens = $notifiable->fcmTokens()->get();

        if ($tokens->isEmpty()) {
            return null;
        }

        return $tokens
            ->groupBy(fn ($token) => $token->locale ?: config('app.locale'))
            ->flatMap(function (Collection $tokens, string $locale) use ($notifiable, $notification) {
                $message = $notification->toFcm($notifiable, $locale);

                return $this->sendMulticast($tokens->pluck('token'), $message, $notifiable, $notification);
            })
            ->values();
    }
}

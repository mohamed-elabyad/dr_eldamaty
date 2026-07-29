<?php

namespace App\Notifications\Channels;

use App\Traits\InteractsWithFcmMulticast;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class FcmChannel
{
    use InteractsWithFcmMulticast;

    /**
     * Send the given notification as a single message to every device token,
     * with no per-locale variation.
     */
    public function send(mixed $notifiable, Notification $notification): ?Collection
    {
        $tokens = $notifiable->fcmTokens()->get();

        if ($tokens->isEmpty()) {
            return null;
        }

        $message = $notification->toFcm($notifiable);

        return $this->sendMulticast($tokens->pluck('token'), $message, $notifiable, $notification);
    }
}

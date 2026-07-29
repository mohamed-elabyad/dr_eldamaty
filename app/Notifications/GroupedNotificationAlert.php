<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Message;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class GroupedNotificationAlert extends Notification implements ShouldQueue
{
    use Queueable;

    private const string TITLE = 'New Notification';

    public function __construct(public string $content) {}

    public function via(object $notifiable): array
    {
        return ['database', FcmChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => self::TITLE,
            'body' => $this->content,
        ];
    }

    public function toFcm(object $notifiable): Message
    {
        return CloudMessage::new()
            ->withNotification(FcmNotification::create(self::TITLE, $this->content))
            ->withData([
                'type' => 'grouped_notification',
            ]);
    }
}

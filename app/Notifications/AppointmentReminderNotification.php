<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Channels\LocalizedFcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Message;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class AppointmentReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['database', LocalizedFcmChannel::class];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => [
                'en' => $this->title('en'),
                'ar' => $this->title('ar'),
            ],
            'body' => [
                'en' => $this->body('en'),
                'ar' => $this->body('ar'),
            ],
        ];
    }

    public function toFcm(object $notifiable, string $locale): Message
    {
        return CloudMessage::new()
            ->withNotification(FcmNotification::create($this->title($locale), $this->body($locale)))
            ->withData([
                'type' => 'appointment_reminder',
                'booking_id' => (string) $this->booking->id,
            ]);
    }

    private function title(string $locale): string
    {
        return __('notifications.appointment_reminder_title', [], $locale);
    }

    private function body(string $locale): string
    {
        return __('notifications.appointment_reminder_body', ['clinic' => $this->booking->clinic->name], $locale);
    }
}

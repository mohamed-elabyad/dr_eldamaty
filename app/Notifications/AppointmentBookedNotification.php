<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Notifications\Channels\LocalizedFcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Message;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class AppointmentBookedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payment $payment) {}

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
                'type' => 'payment_received',
                'booking_id' => (string) $this->payment->booking_id,
            ]);
    }

    private function title(string $locale): string
    {
        return __('notifications.payment_received_title', [], $locale);
    }

    private function body(string $locale): string
    {
        return __('notifications.payment_received_body', [
            'patient' => $this->payment->booking->user->name,
            'amount' => $this->payment->amount,
        ], $locale);
    }
}

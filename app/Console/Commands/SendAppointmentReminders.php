<?php

namespace App\Console\Commands;

use App\Enums\BookingStatusEnum;
use App\Models\Booking;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-appointment-reminders')]
#[Description('Send a reminder notification to patients whose appointment starts within the next 10 minutes')]
class SendAppointmentReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        Booking::query()
            ->with('user')
            ->where('status', BookingStatusEnum::CONFIRMED)
            ->whereNull('reminded_at')
            ->whereDate('date', now()->toDateString())
            ->whereRaw('TIMESTAMP(`date`, `from`) BETWEEN ? AND ?', [now(), now()->addMinutes(10)])
            ->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) {
                    $booking->user->notify(new AppointmentReminderNotification($booking));
                    $booking->update(['reminded_at' => now()]);
                }
            });
    }
}

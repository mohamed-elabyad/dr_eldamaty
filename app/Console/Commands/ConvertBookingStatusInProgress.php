<?php

namespace App\Console\Commands;

use App\Enums\BookingStatusEnum;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:convert-booking-status-in-progress')]
#[Description('Mark bookings whose time window is currently active as in progress')]
class ConvertBookingStatusInProgress extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $now = now();

        $updated = Booking::query()
            ->whereNotIn('status', [BookingStatusEnum::CANCELLED, BookingStatusEnum::COMPLETED])
            ->whereDate('date', $now->toDateString())
            ->where('from', '<=', $now->toTimeString())
            ->where('to', '>=', $now->toTimeString())
            ->update(['status' => BookingStatusEnum::IN_PROGRESS]);

        $this->info("Converted {$updated} booking(s) to In Progress.");
    }
}

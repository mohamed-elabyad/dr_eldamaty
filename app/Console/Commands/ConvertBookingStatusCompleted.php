<?php

namespace App\Console\Commands;

use App\Enums\BookingStatusEnum;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:convert-booking-status-completed')]
#[Description('Mark bookings whose time has passed as completed')]
class ConvertBookingStatusCompleted extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $now = now();

        $updated = Booking::query()
            ->whereNotIn('status', [BookingStatusEnum::CANCELLED, BookingStatusEnum::COMPLETED])
            ->where(function ($query) use ($now) {
                $query->whereDate('date', '<', $now->toDateString())
                    ->orWhere(function ($query) use ($now) {
                        $query->whereDate('date', $now->toDateString())
                            ->where('to', '<=', $now->toTimeString());
                    });
            })
            ->update(['status' => BookingStatusEnum::COMPLETED]);

        $this->info("Converted {$updated} booking(s) to completed.");
    }
}

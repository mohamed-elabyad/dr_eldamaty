<?php

namespace App\Services\V1;

use App\Enums\BookingStatusEnum;
use App\Enums\WeekDaysEnum;
use App\Models\Booking;
use App\Models\ClinicBookingDay;
use App\Models\Setting;
use App\Models\UnavailableDate;
use App\Models\UnavailableSlot;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AvailableSlotsService
{
    /**
     * @return array<int, array{from: string, to: string}>
     */
    public function generate(int $clinicId, string $date): array
    {
        $date = CarbonImmutable::parse($date)->startOfDay();

        if ($this->isDateUnavailable($date)) {
            return [];
        }

        $settings = Setting::query()->firstOrFail();

        if (! $this->isWithinBookingWindow($date, $settings->available_days)) {
            return [];
        }

        $bookingDays = ClinicBookingDay::query()
            ->where('clinic_id', $clinicId)
            ->where('day_of_weak', WeekDaysEnum::fromDate($date))
            ->get();

        if ($bookingDays->isEmpty()) {
            return [];
        }

        $slots = $bookingDays
            ->flatMap(fn (ClinicBookingDay $bookingDay) => $this->buildSlots(
                $bookingDay->from,
                $bookingDay->to,
                $settings->slot_duration,
            ))
            ->all();

        $slots = $this->removeUnavailableSlots($slots, $date);

        return $this->removeBookedSlots($slots, $clinicId, $date);
    }

    /**
     * @return array<int, array{from: string, to: string, is_unavailable: bool, unavailable_slot_id: int|null}>
     */
    public function generateForDate(string $date): array
    {
        $date = CarbonImmutable::parse($date)->startOfDay();

        $settings = Setting::query()->firstOrFail();

        $bookingDay = ClinicBookingDay::query()
            ->where('day_of_weak', WeekDaysEnum::fromDate($date))
            ->first();

        if (! $bookingDay) {
            return [];
        }

        $slots = $this->buildSlots($bookingDay->from, $bookingDay->to, $settings->slot_duration);

        $unavailableSlots = UnavailableSlot::query()
            ->whereDate('date', $date->toDateString())
            ->get();

        return array_map(function (array $slot) use ($unavailableSlots) {
            $match = $unavailableSlots->first(
                fn (UnavailableSlot $unavailableSlot) => $this->overlaps($slot, $unavailableSlot->from, $unavailableSlot->to)
            );

            return [
                'from' => $slot['from'],
                'to' => $slot['to'],
                'is_unavailable' => $match !== null,
                'unavailable_slot_id' => $match?->id,
            ];
        }, $slots);
    }

    private function isDateUnavailable(CarbonImmutable $date): bool
    {
        return UnavailableDate::query()
            ->whereDate('date', $date->toDateString())
            ->exists();
    }

    private function isWithinBookingWindow(CarbonImmutable $date, int $availableDays): bool
    {
        $today = CarbonImmutable::today();

        return $date->between($today, $today->addDays($availableDays - 1));
    }

    /**
     * @return array<int, array{from: string, to: string}>
     */
    private function buildSlots(string $from, string $to, int $slotDuration): array
    {
        $slots = [];

        $slotStart = Carbon::parse($from);
        $end = Carbon::parse($to);

        while ($slotStart->copy()->addMinutes($slotDuration)->lte($end)) {
            $slotEnd = $slotStart->copy()->addMinutes($slotDuration);

            $slots[] = [
                'from' => $slotStart->format('h:i A'),
                'to' => $slotEnd->format('h:i A'),
            ];

            $slotStart = $slotEnd;
        }

        return $slots;
    }

    /**
     * @param  array<int, array{from: string, to: string}> $slots
     * @return array<int, array{from: string, to: string}>
     */
    private function removeUnavailableSlots(array $slots, CarbonImmutable $date): array
    {
        $unavailableSlots = UnavailableSlot::query()
            ->whereDate('date', $date->toDateString())
            ->get(['from', 'to']);

        return $this->removeOverlapping($slots, $unavailableSlots);
    }

    /**
     * @param  array<int, array{from: string, to: string}> $slots
     * @return array<int, array{from: string, to: string}>
     */
    private function removeBookedSlots(array $slots, int $clinicId, CarbonImmutable $date): array
    {
        $bookings = Booking::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('date', $date->toDateString())
            ->where('status', '!=', BookingStatusEnum::CANCELLED)
            ->get(['from', 'to']);

        return $this->removeOverlapping($slots, $bookings);
    }

    /**
     * @param  array<int, array{from: string, to: string}> $slots
     * @param  Collection<int, UnavailableSlot|Booking>    $ranges
     * @return array<int, array{from: string, to: string}>
     */
    private function removeOverlapping(array $slots, Collection $ranges): array
    {
        if ($ranges->isEmpty()) {
            return $slots;
        }

        return array_values(array_filter(
            $slots,
            fn (array $slot) => ! $ranges->contains(
                fn (UnavailableSlot|Booking $range) => $this->overlaps($slot, $range->from, $range->to)
            )
        ));
    }

    /**
     * @param array{from: string, to: string} $slot
     */
    private function overlaps(array $slot, string $rangeStart, string $rangeEnd): bool
    {
        $slotStart = Carbon::parse($slot['from']);
        $slotEnd = Carbon::parse($slot['to']);

        return $slotStart->lt(Carbon::parse($rangeEnd))
            && $slotEnd->gt(Carbon::parse($rangeStart));
    }
}

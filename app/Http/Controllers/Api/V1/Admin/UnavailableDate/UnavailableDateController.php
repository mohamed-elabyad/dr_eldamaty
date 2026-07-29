<?php

namespace App\Http\Controllers\Api\V1\Admin\UnavailableDate;

use App\Enums\WeekDaysEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UnavailableDate\IndexUnavailableDateRequest;
use App\Http\Requests\V1\Admin\UnavailableDate\ToggleUnavailableDateRequest;
use App\Models\ClinicBookingDay;
use App\Models\Setting;
use App\Models\UnavailableDate;
use App\Responses\CustomJsonResponse;
use App\Services\V1\AvailableSlotsService;

class UnavailableDateController extends Controller
{
    public function __construct(
        private readonly AvailableSlotsService $availableSlotsService
    ) {}

    public function index(IndexUnavailableDateRequest $request)
    {
        $availableDays = Setting::query()->firstOrFail()->available_days;

        $clinicId = $request->integer('clinic_id') ?: null;

        $clinicWeekdays = $clinicId
            ? ClinicBookingDay::query()->where('clinic_id', $clinicId)->pluck('day_of_weak')
            : null;

        $dates = collect(range(0, $availableDays - 1))
            ->map(fn (int $offset) => today()->addDays($offset))
            ->when(
                $clinicWeekdays !== null,
                fn ($dates) => $dates->filter(fn ($date) => $clinicWeekdays->contains(WeekDaysEnum::fromDate($date)))
            )
            ->map(fn ($date) => [
                'date' => $date->toDateString(),
                'day' => WeekDaysEnum::fromDate($date)->value,
                'formatted_date' => $date->format('d M Y'),
            ])
            ->values();

        return CustomJsonResponse::success(data: ['dates' => $dates]);
    }

    public function show(string $date)
    {
        $unavailableDate = UnavailableDate::query()->where('date', $date)->first();
        $isDayUnavailable = $unavailableDate !== null;

        $slots = $this->availableSlotsService->generateForDate($date);

        if ($isDayUnavailable) {
            $slots = array_map(fn (array $slot) => [...$slot, 'is_unavailable' => true], $slots);
        }

        return CustomJsonResponse::success(data: [
            'date' => $date,
            'is_day_unavailable' => $isDayUnavailable,
            'unavailable_date_id' => $unavailableDate?->id,
            'slots' => $slots,
        ]);
    }

    public function toggle(ToggleUnavailableDateRequest $request)
    {
        $unavailableDate = UnavailableDate::query()
            ->where('date', $request->date)
            ->first();

        if ($unavailableDate) {
            $unavailableDate->delete();
        } else {
            $unavailableDate = UnavailableDate::query()
                ->create($request->validated());
        }

        return CustomJsonResponse::success(
            message: __('unavailable_date.updated'),
        );
    }
}

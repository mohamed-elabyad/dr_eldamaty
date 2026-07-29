<?php

namespace App\Http\Controllers\Api\V1\Admin\UnavailableSlot;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\UnavailableSlot\ToggleUnavailableSlotRequest;
use App\Models\UnavailableSlot;
use App\Responses\CustomJsonResponse;

class UnavailableSlotController extends Controller
{
    public function toggle(ToggleUnavailableSlotRequest $request)
    {
        $unavailableSlot = UnavailableSlot::query()
            ->where('date', $request->date)
            ->where('from', $request->from)
            ->where('to', $request->to)
            ->first();

        if ($unavailableSlot) {
            $unavailableSlot->delete();
        } else {
            $unavailableSlot = UnavailableSlot::query()
                ->create($request->validated());
        }

        return CustomJsonResponse::success(
            message: __('unavailable_slot.updated'),
        );
    }
}

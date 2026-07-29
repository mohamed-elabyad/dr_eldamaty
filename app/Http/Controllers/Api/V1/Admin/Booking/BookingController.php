<?php

namespace App\Http\Controllers\Api\V1\Admin\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Booking\IndexBookingRequest;
use App\Http\Resources\V1\Admin\BookingResource;
use App\Models\Booking;
use App\Responses\CustomJsonResponse;

class BookingController extends Controller
{
    public function index(IndexBookingRequest $request)
    {
        $bookings = Booking::query()
            ->filter($request->only(['clinic_id', 'status', 'date']))
            ->with(['user', 'clinic'])
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'bookings' => BookingResource::collection($bookings),
                'pagination' => [
                    'current_page' => $bookings->currentPage(),
                    'last_page' => $bookings->lastPage(),
                    'per_page' => $bookings->perPage(),
                    'total' => $bookings->total(),
                ],
            ],
        );
    }

    public function show(Booking $booking)
    {
        return CustomJsonResponse::success(
            data: [
                'booking' => BookingResource::make($booking->load(['user', 'clinic'])),
            ],
        );
    }
}

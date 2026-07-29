<?php

namespace App\Http\Controllers\Api\V1\Stripe;

use App\Enums\PaymentStatusEnum;
use App\Http\Controllers\Api\V1\ApiBaseController;
use App\Models\Booking;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController extends ApiBaseController
{
    public function success(Request $request)
    {
        $booking = Booking::query()->find($request->integer('booking_id'));
        $sessionId = (string) $request->string('session_id');

        $payment = $booking?->payment;

        if (! $payment || $sessionId === '' || ! hash_equals((string) $payment->stripe_session_id, $sessionId)) {
            return CustomJsonResponse::exception(
                message: __('payment.invalid_session'),
                description: __('payment.invalid_session'),
                statusCode: Response::HTTP_BAD_REQUEST,
            );
        }

        if ($payment->payment_status === PaymentStatusEnum::CONFIRMED) {
            return CustomJsonResponse::success(
                message: __('payment.confirmed'),
                data: ['booking' => $booking->toResource()],
            );
        }

        return CustomJsonResponse::success(
            message: __('payment.processing'),
            data: ['booking' => $booking->toResource()],
        );
    }

    public function cancel(Request $request)
    {
        $booking = Booking::query()->find($request->integer('booking_id'));
        $sessionId = (string) $request->string('session_id');

        $payment = $booking?->payment;

        if (! $payment || $sessionId === '' || ! hash_equals((string) $payment->stripe_session_id, $sessionId)) {
            return CustomJsonResponse::exception(
                message: __('payment.invalid_session'),
                description: __('payment.invalid_session'),
                statusCode: Response::HTTP_BAD_REQUEST,
            );
        }

        return CustomJsonResponse::success(
            message: __('payment.cancelled'),
            data: ['booking' => $booking->toResource()],
        );
    }
}

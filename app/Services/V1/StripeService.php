<?php

namespace App\Services\V1;

use App\Enums\BookingStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\AppointmentBookedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Stripe;

class StripeService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function createCheckoutSession(Booking $booking)
    {
        $price_in_EGP = $booking->price;
        $exchange_rate = 50;
        $price_in_USD = round($price_in_EGP / $exchange_rate, 2);

        $session = Session::create([
            'payment_method_types' => config('services.stripe.payment_methods', ['card']),
            'line_items' => [[
                'price_data' => [
                    'currency' => config('services.stripe.currency', 'usd'),
                    'product_data' => [
                        'name' => 'Booking appointment with Dr. Ahmed Eldamaty',
                        'description' => 'Date: '.Carbon::parse($booking->date)->format('j/n/Y').' at '.Carbon::parse($booking->from)->format('g:i A'),
                    ],
                    'unit_amount' => (int) round($price_in_USD * 100),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',

            'success_url' => route('api.v1.stripe.success').'?booking_id='.$booking->id.'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('api.v1.stripe.cancel').'?booking_id='.$booking->id.'&session_id={CHECKOUT_SESSION_ID}',

            'metadata' => [
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
            ],

            'payment_intent_data' => [
                'metadata' => [
                    'booking_id' => $booking->id,
                    'user_id' => $booking->user_id,
                ],
            ],
        ]);

        $booking->payment->update([
            'stripe_session_id' => $session->id,
            'payment_status' => PaymentStatusEnum::PENDING,
        ]);

        return $session;
    }

    public function confirmPayment(Event $event): void
    {
        $session = $event->data->object;
        $payment = Payment::query()->where('booking_id', $session->metadata->booking_id)->first();

        if ($payment) {
            $this->markPaymentConfirmed($payment, $session->payment_intent);
            Notification::send(Admin::all(), new AppointmentBookedNotification($payment));

        }
    }

    public function expirePayment(Event $event): void
    {
        $session = $event->data->object;
        $payment = Payment::query()->where('booking_id', $session->metadata->booking_id)->first();

        if ($payment?->payment_status === PaymentStatusEnum::PENDING) {
            $payment->update(['payment_status' => PaymentStatusEnum::FAILED]);
        }
    }

    public function failPayment(Event $event): void
    {
        $paymentIntent = $event->data->object;
        $payment = Payment::query()->where('booking_id', $paymentIntent->metadata->booking_id)->first();

        if ($payment?->payment_status === PaymentStatusEnum::PENDING) {
            $payment->update(['payment_status' => PaymentStatusEnum::FAILED]);
        }
    }

    public function markPaymentConfirmed(Payment $payment, ?string $paymentIntentId): void
    {
        if ($payment->payment_status === PaymentStatusEnum::CONFIRMED) {
            return;
        }

        $payment->update([
            'payment_status' => PaymentStatusEnum::CONFIRMED,
            'stripe_payment_intent_id' => $paymentIntentId,
            'paid_at' => now(),
        ]);

        $payment->booking->update(['status' => BookingStatusEnum::CONFIRMED]);
    }
}

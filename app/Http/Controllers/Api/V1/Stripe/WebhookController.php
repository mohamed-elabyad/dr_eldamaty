<?php

namespace App\Http\Controllers\Api\V1\Stripe;

use App\Enums\WebhookStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\StripeWebhookEvent;
use App\Services\V1\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

class WebhookController extends Controller
{
    public function __construct(
        private readonly StripeService $stripeService
    ) {}

    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $signature, $webhookSecret);
        } catch (UnexpectedValueException $e) {
            Log::error('Stripe webhook: invalid payload', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook: invalid signature', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $idempotencyKey = 'stripe-webhook-processed:'.$event->id;

        if (Cache::has($idempotencyKey)) {
            return response()->json(['status' => 'success']);
        }

        $lock = Cache::lock('stripe-webhook-lock:'.$event->id, 10);

        if (! $lock->get()) {
            Log::info('Stripe webhook: event is already being processed', ['event_id' => $event->id]);

            return response()->json(['status' => 'success']);
        }

        try {
            $webhookEvent = StripeWebhookEvent::query()->updateOrCreate(
                ['event_id' => $event->id],
                [
                    'type' => $event->type,
                    'api_version' => $event->api_version,
                    'livemode' => $event->livemode,
                    'payload' => $event->toArray(),
                    'status' => WebhookStatusEnum::PENDING,
                ]
            );

            try {
                match ($event->type) {
                    'checkout.session.completed' => $this->stripeService->confirmPayment($event),
                    'checkout.session.expired' => $this->stripeService->expirePayment($event),
                    'payment_intent.payment_failed' => $this->stripeService->failPayment($event),
                    default => Log::info('Stripe webhook: unhandled event', ['type' => $event->type]),
                };
            } catch (Throwable $e) {
                $webhookEvent->update([
                    'status' => WebhookStatusEnum::FAILED,
                    'error' => $e->getMessage(),
                ]);

                Log::error('Stripe webhook: failed to process event', [
                    'event_id' => $event->id,
                    'type' => $event->type,
                    'error' => $e->getMessage(),
                ]);

                return response()->json(['error' => 'Webhook processing failed'], 500);
            }

            $webhookEvent->update([
                'status' => WebhookStatusEnum::PROCESSED,
                'processed_at' => now(),
            ]);

            Cache::put($idempotencyKey, true, now()->addDay());

            return response()->json(['status' => 'success']);
        } finally {
            $lock->release();
        }
    }
}

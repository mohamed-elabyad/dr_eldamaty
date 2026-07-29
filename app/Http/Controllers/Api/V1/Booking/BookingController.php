<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Enums\BookingStatusEnum;
use App\Enums\PaymentMethodEnum;
use App\Enums\PaymentStatusEnum;
use App\Http\Controllers\Api\V1\ApiBaseController;
use App\Http\Requests\V1\Booking\AvailableSlotsRequest;
use App\Http\Requests\V1\Booking\StoreBookingRequest;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\User;
use App\Responses\CustomJsonResponse;
use App\Services\V1\AvailableSlotsService;
use App\Services\V1\StripeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @property-read User $authUser
 */
class BookingController extends ApiBaseController
{
    public function __construct(
        private readonly AvailableSlotsService $availableSlotsService,
        private readonly StripeService $stripeService
    ) {
        parent::__construct();
    }

    public function index(Request $request)
    {
        $bookings = $this->authUser?->bookings
            ?->load(['clinic']);

        return CustomJsonResponse::success(
            data: [
                'bookings' => BookingResource::collection($bookings),
            ]
        );
    }

    public function store(StoreBookingRequest $request)
    {
        $clinicId = $request->integer('clinic_id');
        $date = $request->date('date')->toDateString();
        $from = $request->string('from');
        $to = $request->string('to');

        $availableSlots = $this->availableSlotsService->generate($clinicId, $date);

        $isSlotAvailable = collect($availableSlots)->contains(
            fn (array $slot) => Carbon::parse($slot['from'])->equalTo(Carbon::parse($request->input('from')))
                && Carbon::parse($slot['to'])->equalTo(Carbon::parse($request->input('to')))
        );

        if (! $isSlotAvailable) {
            throw ValidationException::withMessages(['from' => __('booking.slot_unavailable')]);
        }

        $idempotencyKey = "booking-created:{$this->authUser->id}:{$clinicId}:{$date}:{$from}:{$to}";

        if ($cached = Cache::get($idempotencyKey)) {
            return CustomJsonResponse::success(
                message: __('booking.created'),
                data: $cached,
                statusCode: Response::HTTP_CREATED,
            );
        }

        $lock = Cache::lock("booking-lock:{$clinicId}:{$date}:{$from}:{$to}", 10);

        if (! $lock->get()) {
            throw ValidationException::withMessages(['from' => __('booking.slot_unavailable')]);
        }

        try {
            $clinic = Clinic::query()
                ->where('id', $request->clinic_id)
                ->first();

            $booking = DB::transaction(function () use ($request, $clinic) {
                $booking = Booking::query()->create([
                    ...$request->validated(),
                    'user_id' => $this->authUser->id,
                    'status' => BookingStatusEnum::PENDING,
                    'price' => $clinic->price,
                ]);

                $booking->payment()->create([
                    'amount' => $booking->price,
                    'currency' => 'EGP',
                    'payment_method' => PaymentMethodEnum::ONLINE,
                    'payment_status' => PaymentStatusEnum::PENDING,
                ]);

                return $booking;
            });

            $session = $this->stripeService->createCheckoutSession($booking);

            $data = ['checkout_url' => $session->url];

            Cache::put($idempotencyKey, $data, now()->addSeconds(30));

            return CustomJsonResponse::success(
                message: __('booking.created'),
                data: $data,
                statusCode: Response::HTTP_CREATED,
            );
        } finally {
            $lock->release();
        }
    }

    public function cancel(Booking $booking)
    {

        if (in_array($booking->status, [BookingStatusEnum::CANCELLED, BookingStatusEnum::COMPLETED], strict: true)) {
            return CustomJsonResponse::exception(
                message: __('booking.cannot_cancel'),
                description: __('booking.cannot_cancel'),
                statusCode: Response::HTTP_CONFLICT,
            );
        }

        $booking->update(['status' => BookingStatusEnum::CANCELLED]);

        return CustomJsonResponse::success(
            message: __('booking.cancelled'),
            data: ['booking' => $booking->toResource()],
        );
    }

    public function availableSlots(AvailableSlotsRequest $request)
    {
        $slots = $this->availableSlotsService->generate(
            clinicId: $request->integer('clinic_id'),
            date: $request->date('date')->toDateString(),
        );

        return CustomJsonResponse::success(
            data: ['slots' => $slots],
        );
    }
}

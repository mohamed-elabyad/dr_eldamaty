<?php

namespace App\Http\Requests\V1\Admin\Booking;

use App\Enums\BookingStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexBookingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'clinic_id' => ['sometimes', 'nullable', 'integer', 'exists:clinics,id'],
            'status' => [
                'sometimes',
                'nullable',
                Rule::enum(BookingStatusEnum::class)->only([
                    BookingStatusEnum::CONFIRMED,
                    BookingStatusEnum::IN_PROGRESS,
                    BookingStatusEnum::COMPLETED,
                ]),
            ],
            'date' => ['sometimes', 'nullable', 'date'],
        ];
    }
}

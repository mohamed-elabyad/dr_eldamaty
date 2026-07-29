<?php

namespace App\Http\Requests\V1\Booking;

use App\Models\Clinic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'clinic_id' => ['required', 'integer', Rule::exists(Clinic::class, 'id')],
            'date' => ['required', 'date'],
            'from' => ['required', 'date_format:H:i'],
            'to' => [
                'required',
                'date_format:H:i',
                'after:from',
            ],
            'notes' => ['nullable', 'string', 'min:3', 'max:1000'],
        ];
    }
}

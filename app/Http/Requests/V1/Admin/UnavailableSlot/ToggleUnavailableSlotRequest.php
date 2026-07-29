<?php

namespace App\Http\Requests\V1\Admin\UnavailableSlot;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ToggleUnavailableSlotRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'from' => ['required', 'date_format:H:i'],
            'to' => [
                'required',
                'date_format:H:i',
                'after:from',
            ],
        ];
    }
}

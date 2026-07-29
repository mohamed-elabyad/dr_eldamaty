<?php

namespace App\Http\Requests\V1\Admin\UnavailableDate;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ToggleUnavailableDateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $availableDays = Setting::query()->firstOrFail()->available_days;

        return [
            'date' => [
                'required',
                'date',
                'after_or_equal:'.today()->toDateString(),
                'before_or_equal:'.today()->addDays($availableDays - 1)->toDateString(),
            ],
        ];
    }
}

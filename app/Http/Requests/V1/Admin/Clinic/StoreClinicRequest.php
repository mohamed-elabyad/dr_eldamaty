<?php

namespace App\Http\Requests\V1\Admin\Clinic;

use App\Enums\WeekDaysEnum;
use App\Models\Clinic;
use App\Models\ClinicBookingDay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClinicRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'array'],
            'name.ar' => ['required', 'string', 'max:255'],
            'name.en' => ['required', 'string', 'max:255'],

            'address' => ['required', 'array'],
            'address.ar' => ['required', 'string', 'max:255', Rule::unique(Clinic::class, 'address->ar')],
            'address.en' => ['required', 'string', 'max:255', Rule::unique(Clinic::class, 'address->en')],

            'waiting_time' => ['required', 'integer', 'min:0', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],

            'days' => ['required', 'array', 'min:1'],
            'days.*.day_of_weak' => ['required', Rule::enum(WeekDaysEnum::class)],
            'days.*.from' => ['required', 'date_format:H:i'],
            'days.*.to' => ['required', 'date_format:H:i', 'after:days.*.from'],
        ];
    }

    /**
     * A weekday can only belong to a single clinic, so reject any day that
     * another clinic already has registered.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('days', []) as $index => $day) {
                if (! isset($day['day_of_weak'])) {
                    continue;
                }

                $isDayReserved = ClinicBookingDay::query()
                    ->where('day_of_weak', $day['day_of_weak'])
                    ->exists();

                if ($isDayReserved) {
                    $validator->errors()->add(
                        "days.{$index}.day_of_weak",
                        __('clinic.day_already_reserved')
                    );
                }
            }
        });
    }
}

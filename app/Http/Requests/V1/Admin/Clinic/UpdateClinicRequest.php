<?php

namespace App\Http\Requests\V1\Admin\Clinic;

use App\Enums\WeekDaysEnum;
use App\Models\ClinicBookingDay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateClinicRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'array'],
            'name.ar' => ['sometimes', 'string', 'max:255'],
            'name.en' => ['sometimes', 'string', 'max:255'],

            'address' => ['sometimes', 'array'],
            'address.ar' => ['sometimes', 'string', 'max:255'],
            'address.en' => ['sometimes', 'string', 'max:255'],

            'waiting_time' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],

            'days' => ['sometimes', 'array', 'min:1'],
            'days.*.id' => [
                'sometimes',
                'integer',
                Rule::exists(ClinicBookingDay::class, 'id')->where('clinic_id', $this->route('clinic')?->id),
            ],
            'days.*.day_of_weak' => ['sometimes', Rule::enum(WeekDaysEnum::class)],
            'days.*.from' => ['sometimes', 'date_format:H:i'],
            'days.*.to' => ['sometimes', 'date_format:H:i', 'after:days.*.from'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $clinicId = $this->route('clinic')?->id;

            foreach ((array) $this->input('days', []) as $index => $day) {
                $isExistingDay = isset($day['id']);
                $hasAllNewDayFields = isset($day['day_of_weak'], $day['from'], $day['to']);

                if (! $isExistingDay && ! $hasAllNewDayFields) {
                    $validator->errors()->add(
                        "days.{$index}",
                        'A new day requires day_of_weak, from and to.'
                    );
                }

                if (! isset($day['day_of_weak'])) {
                    continue;
                }

                $isDayReserved = ClinicBookingDay::query()
                    ->where('day_of_weak', $day['day_of_weak'])
                    ->where('clinic_id', '!=', $clinicId)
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

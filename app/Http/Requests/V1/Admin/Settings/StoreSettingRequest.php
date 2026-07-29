<?php

namespace App\Http\Requests\V1\Admin\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSettingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slot_duration' => ['required', 'integer', 'min:1', 'max:255'],
            'available_days' => ['required', 'integer', 'min:1'],
        ];
    }
}

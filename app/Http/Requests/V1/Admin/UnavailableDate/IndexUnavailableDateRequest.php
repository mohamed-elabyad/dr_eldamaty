<?php

namespace App\Http\Requests\V1\Admin\UnavailableDate;

use App\Models\Clinic;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexUnavailableDateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'clinic_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Clinic::class, 'id')],
        ];
    }
}

<?php

namespace App\Http\Requests\V1\FcmTokens;

use App\Enums\PlatformEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFcmTokenRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'string', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', Rule::enum(PlatformEnum::class)],
        ];
    }
}

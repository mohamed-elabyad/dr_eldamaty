<?php

namespace App\Http\Requests\V1\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'otp' => ['required', 'string', 'size:4'],
            'email' => ['required', 'email:rfc,dns', 'string', 'max:255', Rule::exists(User::class, 'email')],
            'password' => ['required', 'confirmed', Password::defaults(), 'string'],
        ];
    }
}

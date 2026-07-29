<?php

namespace App\Http\Requests\V1\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResendEmailVerificationOtpRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc,dns', 'string', 'max:255', Rule::exists(User::class, 'email')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = User::where('email', $this->string('email')->toString())->first();

                if ($user && $user->hasVerifiedEmail()) {
                    $validator->errors()->add(
                        'email',
                        __('validation.email_already_verified')
                    );
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests\V1\Admin\Admins;

use App\Models\Admin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateAdminRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:3', 'max:255'],
            'email' => [
                'sometimes',
                'email:rfc,dns',
                Rule::unique(Admin::class, 'email')->ignore($this->route('admin')?->id),
            ],
            'password' => ['sometimes', 'confirmed', Password::defaults(), 'string'],
            'phone' => ['sometimes', 'nullable', 'string', 'min:11', 'max:20'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'role' => [
                'sometimes',
                'string',
                'min:3',
                'max:255',
                Rule::exists(config('permission.table_names.roles'), 'name')->where('guard_name', 'admin'),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

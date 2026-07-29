<?php

namespace App\Http\Requests\V1\Admin\Roles;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'min:3',
                'max:255',
                Rule::unique(config('permission.table_names.roles'), 'name')
                    ->where('guard_name', 'admin')
                    ->ignore($this->route('role')?->id),
            ],
            'permissions' => ['sometimes', 'array', 'min:1'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists(config('permission.table_names.permissions'), 'name')->where('guard_name', 'admin'),
            ],
        ];
    }
}

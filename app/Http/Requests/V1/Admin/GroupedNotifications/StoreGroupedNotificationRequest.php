<?php

namespace App\Http\Requests\V1\Admin\GroupedNotifications;

use App\Enums\GroupedNotificationTargetEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupedNotificationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string'],
            'target' => ['required', Rule::enum(GroupedNotificationTargetEnum::class)],
        ];
    }
}

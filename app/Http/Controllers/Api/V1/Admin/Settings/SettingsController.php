<?php

namespace App\Http\Controllers\Api\V1\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\Settings\StoreSettingRequest;
use App\Models\Setting;
use App\Responses\CustomJsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SettingsController extends Controller
{
    public function store(StoreSettingRequest $request)
    {
        $settings = Setting::query()->first();
        if ($settings) {
            $settings->delete();
        }

        $new_settings = Setting::query()
            ->create($request->validated());

        return CustomJsonResponse::success(
            message: __('settings.created'),
            data: ['settings' => $new_settings],
            statusCode: Response::HTTP_CREATED
        );
    }
}

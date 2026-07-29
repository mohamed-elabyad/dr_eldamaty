<?php

namespace App\Http\Controllers\Api\V1\FcmTokens;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\FcmTokens\StoreFcmTokenRequest;
use App\Http\Requests\V1\FcmTokens\UpdateFcmTokenLocaleRequest;
use App\Models\FcmToken;
use App\Responses\CustomJsonResponse;

class FcmTokenController extends Controller
{
    public function store(StoreFcmTokenRequest $request)
    {
        $tokenable = $request->user();

        FcmToken::updateOrCreate(
            [
                'tokenable_id' => $tokenable->id,
                'tokenable_type' => $tokenable->getMorphClass(),
                'device_id' => $request->validated('device_id'),
            ],
            [
                'personal_access_token_id' => $tokenable->currentAccessToken()->id,
                'token' => $request->validated('token'),
                'platform' => $request->validated('platform'),
                'locale' => app()->getLocale(),
            ]
        );

        return CustomJsonResponse::success();
    }

    public function updateLocale(UpdateFcmTokenLocaleRequest $request)
    {
        $tokenable = $request->user();

        $fcmToken = FcmToken::where('tokenable_id', $tokenable->id)
            ->where('tokenable_type', $tokenable->getMorphClass())
            ->where('device_id', $request->validated('device_id'))
            ->firstOrFail();

        $fcmToken->update(['locale' => $request->validated('locale')]);

        return CustomJsonResponse::success();
    }
}

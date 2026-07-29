<?php

namespace App\Http\Middleware;

use App\Enums\LocaleEnum;
use App\Models\FcmToken;
use Closure;
use Illuminate\Http\Request;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $locale = $request->getPreferredLanguage(array_column(LocaleEnum::cases(), 'value')) ?? config('app.locale');

        app()->setLocale($locale);

        $this->persistLocale($request, $locale);

        return $next($request);
    }

    private function persistLocale(Request $request, string $locale): void
    {
        $notifiable = $request->user('sanctum') ?? $request->user('admin');

        $token = $notifiable?->currentAccessToken();

        if (! $token) {
            return;
        }

        FcmToken::where('personal_access_token_id', $token->id)
            ->where('locale', '!=', $locale)
            ->update(['locale' => $locale]);
    }
}

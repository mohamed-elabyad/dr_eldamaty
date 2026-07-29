<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->enforceMorphMap();
        $this->configurePasswordDefaults();
    }

    private function enforceMorphMap(): void
    {
        Relation::enforceMorphMap([
            User::morphAlias() => User::class,
            Admin::morphAlias() => Admin::class,
        ]);
    }

    private function configurePasswordDefaults(): void
    {
        Password::defaults(
            callback: fn () => Password::min(8)
                ->max(30)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
        );
    }
}

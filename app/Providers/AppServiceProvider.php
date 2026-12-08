<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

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
        Passport::$validateKeyPermissions = ! $this->app->environment('local');

        Passport::enablePasswordGrant();
        Passport::tokensExpireIn(now()->addMinutes(config('auth.passport.access_token_ttl')));
        Passport::refreshTokensExpireIn(now()->addMinutes(config('auth.passport.refresh_token_ttl')));

        // Password reset links point to the Vue frontend instead of a backend route.
        ResetPassword::createUrlUsing(function (object $user, string $token): string {
            return rtrim(config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }
}

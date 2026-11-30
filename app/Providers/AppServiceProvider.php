<?php

namespace App\Providers;

use App\Models\User;
use App\UserRole;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Paginator::useBootstrapFive();

        Gate::define('access-admin-panel', fn (User $user): bool => $user->role === UserRole::Admin->value);

        $this->configureApiRateLimiting();
    }

    /**
     * Configure the rate limiters used by the API routes.
     */
    private function configureApiRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by(
            $request->user()?->getAuthIdentifier() ?: $request->ip()
        ));

        RateLimiter::for('api-auth', function (Request $request): Limit {
            $email = is_string($request->input('email')) ? $request->input('email') : '';

            return Limit::perMinute(5)->by(Str::transliterate(Str::lower($email).'|'.$request->ip()));
        });
    }
}

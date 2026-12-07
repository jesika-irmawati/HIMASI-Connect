<?php

namespace App\Providers;

use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('writes', function (Request $request) {
            return Limit::perMinute(30)
                ->by($this->throttleKey($request))
                ->response($this->throttleResponse());
        });

        RateLimiter::for('admin-writes', function (Request $request) {
            return Limit::perMinute(20)
                ->by($this->throttleKey($request))
                ->response($this->throttleResponse());
        });

        RateLimiter::for('sensitive-writes', function (Request $request) {
            return Limit::perMinute(5)
                ->by($this->throttleKey($request))
                ->response($this->throttleResponse());
        });
    }

    /**
     * Build the rate limiting key for a write action.
     */
    protected function throttleKey(Request $request): string
    {
        return (string) ($request->user()?->getAuthIdentifier() ?: $request->ip());
    }

    /**
     * Build the localized response for a throttled write action.
     */
    protected function throttleResponse(): Closure
    {
        return function (Request $request, array $headers) {
            $seconds = (int) ($headers['Retry-After'] ?? 60);
            $message = __('auth.throttle_write', ['seconds' => $seconds]);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429, $headers)
                : response()->view('errors.429', ['message' => $message], 429, $headers);
        };
    }
}

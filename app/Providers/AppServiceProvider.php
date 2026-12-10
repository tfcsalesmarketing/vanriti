<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        csp_nonce();

        if (($appUrl = config('app.url')) && (app()->isProduction() || app()->runningInConsole())) {
            URL::forceRootUrl($appUrl);
            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        RateLimiter::for('register.per.ip', function (Request $request): Limit {
            return Limit::perMinutes(60, 5)->by($request->ip());
        });

        RateLimiter::for('otp.send', function (Request $request): Limit {
            return Limit::perMinutes(5, 3)->by(($request->ip() ?: 'otp') . ':send');
        });

        RateLimiter::for('otp.verify', function (Request $request): Limit {
            return Limit::perMinutes(60, 10)->by(($request->ip() ?: 'otp') . ':verify');
        });

        RateLimiter::for('checkout', function (Request $request): Limit {
            return Limit::perMinute(8)->by('checkout:'.($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('password.otp', function (Request $request): Limit {
            return Limit::perMinutes(30, 3)->by($request->ip());
        });

        try {
            View::share('cartLineByProduct', app(CartService::class)->items()->keyBy('product_id'));
        } catch (\Throwable) {
            View::share('cartLineByProduct', collect());
        }
    }
}

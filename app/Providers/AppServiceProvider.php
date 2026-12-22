<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        Model::preventLazyLoading(! app()->isProduction());
        
        RateLimiter::for('helpdesk-api', function (Request $request) {
            return Limit::perMinute((int) config('helpdesk.api_rate_limit'))
                ->by($request->user()?->id ?: $request->ip());
        });
        
        RateLimiter::for('ticket-intake', function (Request $request) {
            return Limit::perMinute((int) config('helpdesk.intake_rate_limit'))
                ->by($request->ip());
        });
    }
}

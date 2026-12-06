<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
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
        $proxies = config('trustedproxy.proxies');

        if ($proxies !== null && $proxies !== '') {
            TrustProxies::at($proxies);
        }

        TrustProxies::withHeaders(config('trustedproxy.headers'));
    }
}

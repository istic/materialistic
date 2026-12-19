<?php

namespace App\Providers;

use App\Services\CurrencyConversionService;
use App\Sources\CampaignSourceRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrencyConversionService::class);

        // Drivers are added to this list as they are written (Indiegogo, Fig, Kickstarter).
        $this->app->singleton(CampaignSourceRegistry::class, fn ($app) => new CampaignSourceRegistry([]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        // Behind a reverse proxy or tunnel the app only sees plain HTTP; trust the proxy's
        // X-Forwarded-* headers so generated URLs and cookies use the public https origin.
        $proxies = config('app.trusted_proxies');

        if (is_string($proxies) && $proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }
}

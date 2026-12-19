<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;

use function Pest\Laravel\get;

test('it ignores forwarded headers when proxies are not trusted', function () {
    TrustProxies::flushState(); // the app may already have booted with TRUSTED_PROXIES from .env
    config(['app.trusted_proxies' => null]);
    app()->getProvider(AppServiceProvider::class)->boot();

    get('http://plain.test/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'proxy.test'])
        ->assertOk()
        ->assertSee('http://plain.test/login', false)
        ->assertDontSee('proxy.test', false);

    TrustProxies::flushState();
});

test('it uses the forwarded https origin when proxies are trusted', function () {
    config(['app.trusted_proxies' => '*']);
    app()->getProvider(AppServiceProvider::class)->boot();

    get('http://plain.test/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'proxy.test'])
        ->assertOk()
        ->assertSee('https://proxy.test/login', false)
        ->assertDontSee('plain.test', false);

    TrustProxies::flushState();
});

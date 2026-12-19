<?php

use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

// The deploy copies only public/build/assets out of the image onto the host directory the
// web server serves, so any other file under public/ returns 404 in staging and production.
// Static images therefore go through Vite (resources/images, listed in vite.config.js).

test('it keeps public/ free of files the deploy would not ship', function () {
    $allowed = ['build', 'index.php', 'robots.txt', '.htaccess'];

    $extra = collect(scandir(public_path()))
        ->reject(fn (string $entry) => in_array($entry, ['.', '..', ...$allowed], true))
        ->values()
        ->all();

    expect($extra)->toBe([], 'Static files belong in resources/ and the Vite build, not public/: '.implode(', ', $extra));
});

test('it serves the logo and site icons from the Vite build', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['site' => 'kickstarter']))->create();
    actingAs($user);

    get('/my/stats')->assertOk()
        ->assertSee('build/assets/gift-icon-', false)
        ->assertDontSee('/images/', false);

    get('/my/projects')->assertOk()
        ->assertSee('build/assets/gift-icon-', false)
        ->assertSee('build/assets/kickstarter-', false)
        ->assertDontSee('/images/', false);
});

test('it builds the app icons from the gift glyph on the brand red, not the starter kit placeholder', function () {
    $config = json_decode((string) file_get_contents(base_path('resources/branding/icon-config.json')), true, flags: JSON_THROW_ON_ERROR);
    $glyph = (string) file_get_contents(base_path($config['glyph']));

    expect(strtolower($config['backgroundColor']))->toBe('#d9230f')
        ->and($glyph)->not->toContain('<circle')
        ->and($glyph)->toContain('viewBox')
        ->and($glyph)->toContain('<path');

    $xml = simplexml_load_string($glyph);

    expect($xml)->not->toBeFalse();
});

test('it links the favicons on the app layout', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->create();
    actingAs($user);

    get('/my/stats')->assertOk()
        ->assertSee('rel="icon"', false)
        ->assertSee('build/assets/favicon-', false)
        ->assertSee('rel="apple-touch-icon"', false);
});

test('it links the favicons and logo on the guest layouts', function () {
    foreach (['/login', '/register', '/docs/about'] as $path) {
        get($path)->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('build/assets/favicon-', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('build/assets/gift-icon-', false);
    }
});

<?php

use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\be;
use function Pest\Laravel\from;
use function Pest\Laravel\get;

test('it shows the five section labels in the original order with their icons, then the toggle and Profile', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    be($user)->get('/my/stats')->assertOk()
        ->assertSeeInOrder([
            'glyphicon-stats', 'Stats',
            'glyphicon-list', 'Campaigns',
            'glyphicon-book', 'By Category',
            'glyphicon-calendar', 'Monthly Spend',
            'glyphicon-time', 'Lateness',
            'glyphicon-time', 'Using original times',
            'glyphicon-user', 'Profile',
        ], false)
        ->assertDontSee('Deadlines:')
        ->assertDontSee('Log out');
});

test('it flips the toggle label after the deadline toggle is posted', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();
    be($user);

    get('/my/stats')->assertOk()
        ->assertSee('Using original times')
        ->assertDontSee('Using reasonable times');

    from('/my/stats')->post('/preferences/reasonable')->assertRedirect('/my/stats');

    get('/my/stats')->assertOk()
        ->assertSee('Using reasonable times')
        ->assertDontSee('Using original times');
});

test('it shows the gift-box logo linking to the stats page on app pages', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    be($user)->get('/my/stats')->assertOk()
        ->assertSee('src="'.url('/images/gift-icon.png').'"', false)
        ->assertSee('alt="Materialistic"', false)
        ->assertSee('height="40"', false)
        ->assertSee('href="'.url('/my/stats').'"', false);
});

test('it marks the current section with aria-current on the stats page only', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    $html = be($user)->get('/my/stats')->assertOk()->getContent();

    expect(substr_count((string) $html, 'aria-current="page"'))->toBe(1)
        ->and($html)->toMatch('#href="'.preg_quote(url('/my/stats'), '#').'"[^>]*aria-current="page"[^>]*>\s*<span[^>]*glyphicon-stats#');
});

test('it marks the campaigns item as current on the campaigns page', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    $html = be($user)->get('/my/projects')->assertOk()->getContent();

    expect(substr_count((string) $html, 'aria-current="page"'))->toBe(1)
        ->and($html)->toMatch('#href="'.preg_quote(url('/my/projects'), '#').'"[^>]*aria-current="page"#')
        ->and($html)->not->toMatch('#href="'.preg_quote(url('/my/stats'), '#').'"[^>]*aria-current#');
});

test('it marks the profile item as current on the profile page', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    $html = be($user)->get('/profile')->assertOk()->getContent();

    expect($html)->toMatch('#href="'.preg_quote(url('/profile'), '#').'"[^>]*aria-current="page"#');
});

test('it shows the logo and the red bar on the public and auth layouts', function () {
    foreach (['/docs/about', '/login', '/register'] as $path) {
        get($path)->assertOk()
            ->assertSee('src="'.url('/images/gift-icon.png').'"', false)
            ->assertSee('alt="Materialistic"', false)
            ->assertSee('bg-brand', false);
    }
});

test('it shows the footer links in the original order with the year range', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    foreach ([get('/docs/about'), get('/login'), be($user)->get('/my/stats')] as $response) {
        $response->assertOk()->assertSeeInOrder([
            '<footer',
            'href="'.url('/docs/colophon').'"',
            'href="'.url('/docs/terms').'"',
            'href="'.url('/docs/cookies').'"',
            'href="'.url('/docs/about').'"',
            '© Istic 2013-'.now()->year,
        ], false);
    }
});

test('it never asks Google Fonts or a font CDN for anything', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->create();

    foreach ([get('/docs/about'), get('/login'), be($user)->get('/my/stats'), be($user)->get('/profile')] as $response) {
        $response->assertOk()
            ->assertDontSee('fonts.googleapis.com')
            ->assertDontSee('fonts.gstatic.com')
            ->assertDontSee('fonts.bunny.net');
    }
});

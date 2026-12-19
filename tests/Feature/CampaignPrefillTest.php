<?php

use App\Models\Campaign;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('it prefills the form from url and name query parameters', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create?'.http_build_query([
        'url' => 'https://example.test/games/cool-game',
        'name' => 'My Chosen Name',
        'creator' => 'Ada',
        'category' => 'Games',
    ]))
        ->assertOk()
        ->assertSee('name="url" value="https://example.test/games/cool-game"', false)
        ->assertSee('name="name" value="My Chosen Name"', false)
        ->assertSee('name="creator" value="Ada"', false)
        ->assertSee('name="category" value="Games"', false);
});

test('it suggests the canonical url and a name from a kickstarter url alone', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create?'.http_build_query(['url' => 'https://www.kickstarter.com/projects/some-creator/cool-game-2/description?ref=x#top']))
        ->assertOk()
        ->assertSee('name="url" value="https://www.kickstarter.com/projects/some-creator/cool-game-2"', false)
        ->assertSee('name="name" value="Cool Game 2"', false);
});

test('it escapes hostile prefill values', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create?'.http_build_query(['name' => '"><script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', false);
});

test('it silently drops invalid prefill parameters', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create?'.http_build_query([
        'photo' => 'javascript:alert(1)',
        'name' => str_repeat('a', 256),
        'url' => 'javascript:alert(1)',
    ]))
        ->assertOk()
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee(str_repeat('a', 256), false)
        ->assertSee('name="name" value=""', false)
        ->assertSee('name="photo" value=""', false);
});

test('it carries a valid photo into a hidden field', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create?'.http_build_query(['photo' => 'https://img.example.test/a.jpg']))
        ->assertOk()
        ->assertSee('<input type="hidden" name="photo" value="https://img.example.test/a.jpg">', false);
});

test('it defaults the currency to the home currency of the user', function () {
    actingAs(User::factory()->create(['home_currency' => 'EUR']));

    get('/campaigns/create')->assertOk()->assertSee('name="currency" value="EUR"', false);
});

test('it keeps guests and unverified users away from prefill', function () {
    get('/campaigns/create?url=https://example.test/a')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/campaigns/create?url=https://example.test/a')->assertRedirect('/email/verify');
});

test('it stores a kickstarter campaign with its canonical url and derived site', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Cool Game',
        'url' => 'https://www.kickstarter.com/projects/some-creator/cool-game-2?ref=x#y',
        'target' => 5000,
        'status' => 'live',
        'creator' => 'Ada',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
        'photo' => 'https://img.example.test/a.jpg',
        'date_end' => '2025-06-30',
    ])->assertRedirect();

    $campaign = Campaign::firstOrFail();

    expect($campaign->url)->toBe('https://www.kickstarter.com/projects/some-creator/cool-game-2')
        ->and($campaign->site)->toBe('kickstarter')
        ->and($campaign->photo)->toBe('https://img.example.test/a.jpg');
});

test('it reuses the campaign when the same url comes back with a different query string', function () {
    actingAs(User::factory()->create());
    $existing = Campaign::factory()->create(['url' => 'https://www.kickstarter.com/projects/some-creator/cool-game-2']);

    post('/campaigns', [
        'name' => 'Cool Game',
        'url' => 'https://www.kickstarter.com/projects/some-creator/cool-game-2/description?utm_source=mail',
        'target' => 5000,
        'status' => 'live',
        'creator' => 'Ada',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
        'date_end' => '2025-06-30',
    ])->assertRedirect('/pledges/create?campaign='.$existing->id);

    expect(Campaign::count())->toBe(1);
});

test('it stores an unknown host with site manual', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Indie Thing',
        'url' => 'https://games.example.test/indie-thing/',
        'target' => 100,
        'status' => 'live',
        'creator' => 'Bob',
        'currency' => 'GBP',
        'category' => 'Games',
        'country' => 'GB',
        'date_end' => '2025-06-30',
    ])->assertRedirect();

    $campaign = Campaign::firstOrFail();

    expect($campaign->url)->toBe('https://games.example.test/indie-thing')
        ->and($campaign->site)->toBe('manual');
});

test('it ignores a smuggled site field', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Cool Game',
        'url' => 'https://www.kickstarter.com/projects/a/b',
        'site' => 'indiegogo',
        'target' => 100,
        'status' => 'live',
        'creator' => 'Bob',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
        'date_end' => '2025-06-30',
    ])->assertRedirect();

    expect(Campaign::firstOrFail()->site)->toBe('kickstarter');
});

test('it refuses non-http urls and creates nothing', function () {
    actingAs(User::factory()->create());

    foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>'] as $url) {
        post('/campaigns', [
            'name' => 'Bad',
            'url' => $url,
            'target' => 100,
            'status' => 'live',
            'creator' => 'Bob',
            'currency' => 'USD',
            'category' => 'Games',
            'country' => 'US',
        ])->assertSessionHasErrors('url');
    }

    expect(Campaign::count())->toBe(0);
});

test('it refuses a non-http photo url', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Bad Photo',
        'url' => 'https://example.test/bad-photo',
        'photo' => 'javascript:alert(1)',
        'target' => 100,
        'status' => 'live',
        'creator' => 'Bob',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
        'date_end' => '2025-06-30',
    ])->assertSessionHasErrors('photo');

    expect(Campaign::count())->toBe(0);
});

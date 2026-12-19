<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it shows the bookmarklet link on the add campaign page', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')
        ->assertOk()
        ->assertSee('drag this to your bookmarks bar', false)
        ->assertSee('Add to Materialistic')
        ->assertSee('href="javascript:(function(){', false)
        ->assertSee('og:title', false);
});

test('it renders a bookmarklet href that a browser decodes to exactly the intended script', function () {
    actingAs(User::factory()->create());

    $html = get('/campaigns/create')->assertOk()->getContent();

    preg_match('/<a href="(javascript:[^"]*)" class="[^"]*" id="bookmarklet"[^>]*>/', (string) $html, $matches);

    expect($matches)->toHaveCount(2);

    $decoded = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);

    expect($decoded)->toStartWith('javascript:(function(){')
        ->and($decoded)->toEndWith('})();')
        ->and($decoded)->toContain('/campaigns/create"+\'?\'+new URLSearchParams({url:u.slice(0,2048)')
        ->and($decoded)->toContain('m(\'meta[property="og:title"]\')||d.title')
        ->and($decoded)->not->toContain('&quot;')
        ->and($decoded)->not->toContain('&#039;')
        ->and($decoded)->not->toContain("\n");
});

test('it keeps guests and unverified users away from the bookmarklet', function () {
    get('/campaigns/create')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/campaigns/create')->assertRedirect('/email/verify');
});

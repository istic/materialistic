<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it marks the bookmarklet link so the install script can catch its click', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')
        ->assertOk()
        ->assertSee('data-bookmarklet', false)
        ->assertSee('data-bookmark-title="Add to Materialistic"', false);
});

test('it has a polite status area for the install instructions', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')
        ->assertOk()
        ->assertSee('data-bookmarklet-status', false)
        ->assertSee('role="status"', false)
        ->assertSee('aria-live="polite"', false);
});

test('it keeps a hidden read-only copy of the bookmarklet for browsers that block the clipboard', function () {
    actingAs(User::factory()->create());

    $html = (string) get('/campaigns/create')->assertOk()->getContent();

    preg_match('/<a href="(javascript:[^"]*)"[^>]*id="bookmarklet"/', $html, $link);
    preg_match('/<input[^>]*data-bookmarklet-code[^>]*>/', $html, $tag);
    preg_match('/value="(javascript:[^"]*)"/', $tag[0] ?? '', $copy);

    expect($link)->toHaveCount(2)
        ->and($copy)->toHaveCount(2)
        ->and(html_entity_decode($copy[1], ENT_QUOTES | ENT_HTML5))->toBe(html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5))
        ->and($tag[0])->toContain('readonly')
        ->and($tag[0])->toContain('hidden');
});

test('it loads the install script on the add campaign page only', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')->assertOk()->assertSee('build/assets/bookmarklet-', false);
    get('/profile')->assertOk()->assertDontSee('build/assets/bookmarklet-', false);
    get('/my/stats')->assertDontSee('build/assets/bookmarklet-', false);
});

test('it still tells people they can drag the link to their bookmarks bar', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')->assertOk()->assertSee('drag this to your bookmarks bar', false);
});

test('it no longer shows the bookmarklet on the profile page', function () {
    actingAs(User::factory()->create());

    get('/profile')
        ->assertOk()
        ->assertDontSee('id="bookmarklet"', false)
        ->assertDontSee('data-bookmarklet', false)
        ->assertDontSee('javascript:(function', false);
});

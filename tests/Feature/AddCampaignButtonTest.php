<?php

use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it shows Add a campaign as a primary button on the campaigns page', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create())->create();
    actingAs($user);

    $html = (string) get('/my/projects?status=waiting')->assertOk()->getContent();

    preg_match('/<a href="'.preg_quote(url('/campaigns/create'), '/').'"([^>]*)>\s*Add a campaign\s*<\/a>/', $html, $button);

    expect($button)->toHaveCount(2)
        ->and($button[1])->toContain('btn')
        ->and($button[1])->toContain('btn-primary');
});

test('it keeps the inline add a campaign link in the empty message as plain text', function () {
    actingAs(User::factory()->create());

    $html = (string) get('/my/projects?status=waiting')->assertOk()->getContent();

    preg_match('/No pledges here\. <a href="'.preg_quote(url('/campaigns/create'), '/').'"([^>]*)>Add a campaign<\/a>/', $html, $inline);

    expect($inline)->toHaveCount(2)
        ->and($inline[1])->not->toContain('btn');
});

test('it shows the button on every tab', function (string $status) {
    actingAs(User::factory()->create());

    get('/my/projects?status='.$status)
        ->assertOk()
        ->assertSee('btn btn-primary', false);
})->with(['waiting', 'complete', 'failed']);

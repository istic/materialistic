<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it lists only the signed in users pledges ordered by campaign name', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Zebra Game']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['name' => 'Someone Elses']))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSeeInOrder(['Alpha Game', 'Zebra Game'])
        ->assertDontSee('Someone Elses');
});

test('it filters to waiting and delivered pledges', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Waiting Game']))->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Arrived Game']))->create(['delivered' => Delivered::Yes]);
    actingAs($user);

    get('/my/projects?status=waiting')->assertSee('Waiting Game')->assertDontSee('Arrived Game');
    get('/my/projects?status=delivered')->assertSee('Arrived Game')->assertDontSee('Waiting Game');
});

test('it rejects an unknown status filter', function () {
    actingAs(User::factory()->create());

    get('/my/projects?status=bogus')->assertSessionHasErrors('status');
});

test('it shows the status label and the active deadline mode', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->create(['delivered' => Delivered::No, 'date_promised' => '2000-01-01']);
    actingAs($user);

    get('/my/projects')->assertSee('In Progress, but Late')->assertSee('Original');
});

test('it escapes campaign names and only links http campaign urls', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create([
        'name' => '<script>alert(1)</script>',
        'url' => 'javascript:alert(1)',
    ]))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:', false);
});

test('it renders delivery buttons as patch forms', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    get('/my/projects')->assertSee('action="'.url('/pledges/'.$pledge->id.'/delivery').'"', false)
        ->assertSee('name="_method" value="PATCH"', false);
});

test('it needs a signed in verified user', function () {
    get('/my/projects')->assertRedirect('/login');
});

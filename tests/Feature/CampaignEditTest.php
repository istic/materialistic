<?php

use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\seed;

test('it lets someone with a pledge edit the campaign dates', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['date_start' => null, 'date_end' => null]);
    Pledge::factory()->for($user)->for($campaign)->create();
    actingAs($user);

    get("/campaigns/{$campaign->id}/edit")->assertOk()
        ->assertSee('name="date_start"', false)
        ->assertSee('name="date_end"', false);

    put("/campaigns/{$campaign->id}", ['date_start' => '2025-05-01', 'date_end' => '2025-06-30'])
        ->assertRedirect('/my/projects');

    $campaign->refresh();

    expect($campaign->date_start->toDateString())->toBe('2025-05-01')
        ->and($campaign->date_end->toDateString())->toBe('2025-06-30');
});

test('it keeps the end date required and the start date before it when editing', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['date_end' => '2025-06-30']);
    Pledge::factory()->for($user)->for($campaign)->create();
    actingAs($user);

    put("/campaigns/{$campaign->id}", ['date_end' => ''])->assertSessionHasErrors('date_end');
    put("/campaigns/{$campaign->id}", ['date_start' => '2025-07-01', 'date_end' => '2025-06-30'])->assertSessionHasErrors('date_start');

    expect($campaign->refresh()->date_end->toDateString())->toBe('2025-06-30');
});

test('it forbids people with no pledge on the campaign', function () {
    $campaign = Campaign::factory()->create(['date_end' => '2025-06-30']);
    actingAs(User::factory()->create());

    get("/campaigns/{$campaign->id}/edit")->assertForbidden();
    put("/campaigns/{$campaign->id}", ['date_end' => '2026-01-01'])->assertForbidden();

    expect($campaign->refresh()->date_end->toDateString())->toBe('2025-06-30');
});

test('it lets an admin edit any campaign', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole(Role::Admin->value);
    $campaign = Campaign::factory()->create(['date_end' => '2025-06-30']);
    actingAs($admin);

    put("/campaigns/{$campaign->id}", ['date_end' => '2026-01-01'])->assertRedirect('/my/projects');

    expect($campaign->refresh()->date_end->toDateString())->toBe('2026-01-01');
});

test('it keeps guests and unverified users out', function () {
    $campaign = Campaign::factory()->create();

    get("/campaigns/{$campaign->id}/edit")->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get("/campaigns/{$campaign->id}/edit")->assertRedirect('/email/verify');
});

test('it links to the campaign dates from the pledge edit page', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create();
    actingAs($user);

    get("/pledges/{$pledge->id}/edit")->assertOk()
        ->assertSee("/campaigns/{$pledge->campaign_id}/edit", false);
});

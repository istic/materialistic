<?php

use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\seed;

// Campaign rows are shared by every backer, and anyone can pledge to any campaign, so
// "has a pledge" is not a trust signal: only admins may change a campaign's dates.

test('it lets an admin edit the campaign dates', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $campaign = Campaign::factory()->create(['date_start' => null, 'date_end' => null]);
    actingAs($admin);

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
    seed(RoleSeeder::class);
    $campaign = Campaign::factory()->create(['date_end' => '2025-06-30']);
    actingAs(User::factory()->create()->assignRole('admin'));

    put("/campaigns/{$campaign->id}", ['date_end' => ''])->assertSessionHasErrors('date_end');
    put("/campaigns/{$campaign->id}", ['date_start' => '2025-07-01', 'date_end' => '2025-06-30'])->assertSessionHasErrors('date_start');

    expect($campaign->refresh()->date_end->toDateString())->toBe('2025-06-30');
});

test('it forbids a backer from editing the dates of a campaign they pledged to', function () {
    seed(RoleSeeder::class);
    $user = User::factory()->create()->assignRole('user');
    $campaign = Campaign::factory()->create(['date_end' => '2025-06-30']);
    Pledge::factory()->for($user)->for($campaign)->create();
    actingAs($user);

    get("/campaigns/{$campaign->id}/edit")->assertForbidden();
    put("/campaigns/{$campaign->id}", ['date_end' => '2026-01-01'])->assertForbidden();

    expect($campaign->refresh()->date_end->toDateString())->toBe('2025-06-30');
});

test('it keeps guests and unverified users out', function () {
    $campaign = Campaign::factory()->create();

    get("/campaigns/{$campaign->id}/edit")->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get("/campaigns/{$campaign->id}/edit")->assertRedirect('/email/verify');
});

test('it shows the edit-dates link on the pledge page to admins only', function () {
    seed(RoleSeeder::class);
    $backer = User::factory()->create()->assignRole('user');
    $pledge = Pledge::factory()->for($backer)->create();

    actingAs($backer);
    get("/pledges/{$pledge->id}/edit")->assertOk()
        ->assertDontSee("/campaigns/{$pledge->campaign_id}/edit", false);

    $admin = User::factory()->create()->assignRole('admin');
    $adminPledge = Pledge::factory()->for($admin)->create();

    actingAs($admin);
    get("/pledges/{$adminPledge->id}/edit")->assertOk()
        ->assertSee("/campaigns/{$adminPledge->campaign_id}/edit", false);
});

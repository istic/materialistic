<?php

use App\Enums\CampaignStatus;
use App\Enums\Delivered;
use App\Enums\Pronoun;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

test('it relates users, pledges and campaigns with enum casts', function () {
    $user = User::factory()->create(['pronoun' => Pronoun::Spivak, 'home_currency' => 'GBP']);
    $campaign = Campaign::factory()->create(['status' => CampaignStatus::Live]);
    $pledge = Pledge::factory()->for($user)->for($campaign)->create(['delivered' => Delivered::Partially]);

    expect($user->fresh()->pronoun)->toBe(Pronoun::Spivak)
        ->and($user->pledges->first()->is($pledge))->toBeTrue()
        ->and($campaign->pledges->first()->delivered)->toBe(Delivered::Partially)
        ->and($pledge->campaign->status)->toBe(CampaignStatus::Live);
});

test('it logs entries against campaigns and pledges', function () {
    $pledge = Pledge::factory()->create();
    $pledge->logs()->create(['entry' => 'Shipped']);
    $pledge->campaign->logs()->create(['entry' => 'Funded']);

    expect($pledge->logs)->toHaveCount(1)->and($pledge->campaign->logs)->toHaveCount(1);
});

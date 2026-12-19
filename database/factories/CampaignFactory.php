<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Campaign> */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'url' => fake()->url(),
            'site' => 'kickstarter',
            'target' => 10000,
            'pledged' => 12000,
            'currency' => 'USD',
            'status' => CampaignStatus::Live,
        ];
    }
}

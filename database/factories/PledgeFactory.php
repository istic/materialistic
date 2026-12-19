<?php

namespace Database\Factories;

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pledge> */
class PledgeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'backing_tier' => 'Basic',
            'value' => 25,
            'delivered' => Delivered::No,
        ];
    }
}

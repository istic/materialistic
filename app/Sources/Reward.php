<?php

namespace App\Sources;

use Illuminate\Support\Carbon;

final readonly class Reward
{
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public float $minimum,
        public ?Carbon $estimatedDelivery,
    ) {}
}

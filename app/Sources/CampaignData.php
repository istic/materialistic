<?php

namespace App\Sources;

use App\Enums\CampaignStatus;
use Illuminate\Support\Carbon;

final readonly class CampaignData
{
    public function __construct(
        public string $site,
        public string $name,
        public string $url,
        public float $target,
        public float $pledged,
        public string $currency,
        public CampaignStatus $status,
        public string $creator,
        public string $category,
        public ?string $photo,
        public string $country,
        public int $backerCount,
        public ?Carbon $dateStart,
        public ?Carbon $dateEnd,
    ) {}

    /** @return array<string, mixed> the Campaign fillable attributes */
    public function toAttributes(): array
    {
        return [
            'site' => $this->site,
            'name' => $this->name,
            'url' => $this->url,
            'target' => $this->target,
            'pledged' => $this->pledged,
            'currency' => $this->currency,
            'status' => $this->status,
            'creator' => $this->creator,
            'category' => $this->category,
            'photo' => $this->photo,
            'country' => $this->country,
            'backer_count' => $this->backerCount,
            'date_start' => $this->dateStart,
            'date_end' => $this->dateEnd,
            'date_checked' => now(),
        ];
    }
}

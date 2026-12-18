<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string|null $currency
 * @property string|null $category
 * @property Carbon|null $date_end
 */
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'url', 'site', 'target', 'pledged', 'currency', 'status', 'creator', 'category',
        'photo', 'country', 'backer_count', 'date_start', 'date_end', 'date_checked',
    ];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'date_start' => 'datetime',
            'date_end' => 'datetime',
            'date_checked' => 'datetime',
        ];
    }

    /** @return HasMany<Pledge, $this> */
    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    /** @return HasMany<CampaignLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(CampaignLog::class);
    }
}

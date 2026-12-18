<?php

namespace App\Models;

use App\Enums\Delivered;
use Database\Factories\PledgeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pledge extends Model
{
    /** @use HasFactory<PledgeFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'campaign_id', 'backing_tier', 'description', 'value', 'delivered',
        'date_promised', 'date_reasonable', 'date_delivered',
    ];

    /** Mirrors the column default in the migration. */
    protected $attributes = [
        'delivered' => 'No',
    ];

    protected function casts(): array
    {
        return [
            'delivered' => Delivered::class,
            'date_promised' => 'date',
            'date_reasonable' => 'date',
            'date_delivered' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** @return HasMany<PledgeLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(PledgeLog::class);
    }
}

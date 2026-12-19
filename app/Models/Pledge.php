<?php

namespace App\Models;

use App\Enums\Delivered;
use App\Enums\PledgeStatus;
use App\Services\CurrencyConversionService;
use Database\Factories\PledgeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Delivered $delivered
 * @property Carbon|null $date_promised
 * @property Carbon|null $date_reasonable
 * @property Carbon|null $date_delivered
 */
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

    protected static function booted(): void
    {
        // An undelivered pledge never has a delivery date.
        static::saving(function (Pledge $pledge): void {
            if ($pledge->delivered === Delivered::No) {
                $pledge->date_delivered = null;
            }
        });
    }

    /** @param Builder<Pledge> $query */
    public function scopeWaiting(Builder $query): void
    {
        $query->whereIn('delivered', [Delivered::No->value, Delivered::Partially->value, Delivered::Failed->value]);
    }

    /** @param Builder<Pledge> $query */
    public function scopeInProgress(Builder $query): void
    {
        $query->whereIn('delivered', [Delivered::No->value, Delivered::Partially->value]);
    }

    /** @param Builder<Pledge> $query */
    public function scopeFailed(Builder $query): void
    {
        $query->where('delivered', Delivered::Failed->value);
    }

    /** @param Builder<Pledge> $query */
    public function scopeDelivered(Builder $query): void
    {
        $query->where('delivered', Delivered::Yes->value);
    }

    public function deadline(bool $reasonable = false): ?Carbon
    {
        return ($reasonable ? $this->date_reasonable : null) ?? $this->date_promised;
    }

    public function isLate(bool $reasonable = false): bool
    {
        $deadline = $this->deadline($reasonable);

        return $deadline !== null && ($this->date_delivered ?? now())->greaterThan($deadline);
    }

    /** Weeks between the deadline and delivery (or today if undelivered); negative when early. */
    public function latenessInWeeks(bool $reasonable = false): ?float
    {
        $deadline = $this->deadline($reasonable);

        return $deadline === null ? null : $deadline->diffInWeeks($this->date_delivered ?? now(), false);
    }

    /** Days between the deadline and delivery (or today if undelivered); negative when early. */
    public function latenessInDays(bool $reasonable = false): ?float
    {
        $deadline = $this->deadline($reasonable);

        return $deadline === null ? null : $deadline->diffInDays($this->date_delivered ?? now(), false);
    }

    /** The pledge value in $currency, at the campaign's end-date rates once it has ended; null when no rate exists. */
    public function valueIn(string $currency, CurrencyConversionService $converter): ?float
    {
        $campaign = $this->campaign;
        $ended = $campaign->date_end !== null && $campaign->date_end->isPast();

        return $converter->convert(
            (float) ($this->value ?? 0),
            $campaign->currency ?? $currency,
            $currency,
            $ended ? $campaign->date_end : null,
        );
    }

    public function status(bool $reasonable = false): PledgeStatus
    {
        return match (true) {
            $this->delivered === Delivered::Failed => PledgeStatus::Failed,
            $this->delivered === Delivered::Yes => $this->isLate($reasonable) ? PledgeStatus::ArrivedLate : PledgeStatus::Arrived,
            default => $this->isLate($reasonable) ? PledgeStatus::InProgressLate : PledgeStatus::InProgress,
        };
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

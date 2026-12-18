<?php

namespace App\Models;

use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $date
 * @property string $base
 * @property array<string, float> $rates
 */
class ExchangeRate extends Model
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    protected $fillable = ['date', 'base', 'rates'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'rates' => 'array'];
    }
}

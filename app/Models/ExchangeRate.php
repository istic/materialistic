<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = ['date', 'base', 'rates'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'rates' => 'array'];
    }
}

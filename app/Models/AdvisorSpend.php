<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One model call the package advisor made: reserved at its worst case before
 * the call, replaced with what it actually cost when it settled. A call that
 * never settled (a worker died) keeps counting at its reservation, so the
 * monthly total can only over-state spend, never under-state it.
 */
class AdvisorSpend extends Model
{
    protected $table = 'advisor_spend';

    protected $fillable = ['call_id', 'month', 'provider', 'model', 'reserved_usd', 'charged_usd', 'outcome', 'settled_at'];

    protected function casts(): array
    {
        return [
            'reserved_usd' => 'float',
            'charged_usd' => 'float',
            'settled_at' => 'datetime',
        ];
    }
}

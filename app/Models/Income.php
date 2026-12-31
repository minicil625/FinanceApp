<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Income extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'source',
        'amount',
        'income_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'income_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function scopeForMonth($query, int $month, int $year)
    {
        $m = max(1, min(12, $month));
        $y = max(2000, min(2100, $year));
        $start = \Carbon\Carbon::create($y, $m, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $query->whereBetween('income_date', [$start->toDateString(), $end->toDateTimeString()]);
    }
}

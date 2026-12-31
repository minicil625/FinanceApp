<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsGoal extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'target_amount',
        'current_amount',
        'target_date',
        'color',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'current_amount' => 'integer',
            'target_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progressPercentage(): float
    {
        if ($this->target_amount <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->current_amount / $this->target_amount) * 100, 1));
    }

    public function remainingAmount(): int
    {
        return max(0, $this->target_amount - $this->current_amount);
    }

    public function isCompleted(): bool
    {
        return $this->target_amount > 0 && $this->current_amount >= $this->target_amount;
    }

    public function style(): array
    {
        return Category::COLOR_STYLES[$this->color] ?? Category::COLOR_STYLES['green'];
    }
}

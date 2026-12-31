<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    public const TYPES = ['cash', 'bank', 'ewallet'];

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'balance',
        'color',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function style(): array
    {
        return Category::COLOR_STYLES[$this->color] ?? Category::COLOR_STYLES['blue'];
    }
}

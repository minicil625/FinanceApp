<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'wallet_id',
        'title',
        'details',
        'category',
        'amount',
        'receipt',
        'expense_date',
    ];

    protected $casts = [
        'expense_date' => 'datetime',
        'amount' => 'integer',
    ];

    /**
     * Get the user that owns the expense
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the category model associated with this expense
     */
    public function categoryModel(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Get the wallet associated with this expense (optional)
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Scope to filter by month and year using an index-friendly date range.
     */
    public function scopeForMonth($query, $month, $year)
    {
        $m = max(1, min(12, (int) $month));
        $y = max(2000, min(2100, (int) $year));
        $start = \Carbon\Carbon::create($y, $m, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return $query->whereBetween('expense_date', [$start->toDateString(), $end->toDateTimeString()]);
    }

    /**
     * Scope to filter by category ID or slug
     */
    public function scopeByCategory($query, $category)
    {
        if (!$category || $category === 'all') {
            return $query;
        }

        if (is_numeric($category)) {
            return $query->where('category_id', (int) $category);
        }

        return $query->where('category', $category);
    }

    /**
     * Scope to search title and details by keyword
     */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', '%' . $term . '%')
              ->orWhere('details', 'like', '%' . $term . '%');
        });
    }
}
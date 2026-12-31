<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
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
     * Scope to filter by month and year
     */
    public function scopeForMonth($query, $month, $year)
    {
        return $query->whereMonth('expense_date', $month)
                     ->whereYear('expense_date', $year);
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
}
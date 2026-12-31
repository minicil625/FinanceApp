<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class RecurringExpense extends Model
{
    public const FREQUENCIES = ['daily', 'weekly', 'monthly', 'yearly'];

    protected $fillable = [
        'user_id',
        'category_id',
        'wallet_id',
        'title',
        'details',
        'amount',
        'frequency',
        'next_due_date',
        'is_active',
        'last_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'next_due_date' => 'date',
            'is_active' => 'boolean',
            'last_processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Calculate the next due date after the given reference date.
     */
    public function calculateNextDueDate(?Carbon $from = null): Carbon
    {
        $base = ($from ?? $this->next_due_date ?? now())->copy();

        return match ($this->frequency) {
            'daily' => $base->addDay(),
            'weekly' => $base->addWeek(),
            'yearly' => $base->addYear(),
            default => $base->addMonthNoOverflow(),
        };
    }

    /**
     * Log this recurring bill as a real Expense, debit wallet if linked, and advance next_due_date.
     */
    public function processOccurrence(?Carbon $paidDate = null): Expense
    {
        return DB::transaction(function () use ($paidDate) {
            $user = $this->user;
            $categories = $user->ensureDefaultCategories();
            $category = $this->category ?? $categories->first();

            $expenseDate = ($paidDate ?? $this->next_due_date ?? now())->toDateString();

            $expense = Expense::create([
                'user_id' => $this->user_id,
                'category_id' => $category?->id,
                'wallet_id' => $this->wallet_id,
                'title' => $this->title,
                'details' => $this->details ?: __('messages.recurring_auto_note'),
                'category' => $category?->slug ?? 'home_utilities',
                'amount' => $this->amount,
                'expense_date' => $expenseDate,
            ]);

            if ($this->wallet_id) {
                Wallet::where('id', $this->wallet_id)
                    ->where('user_id', $this->user_id)
                    ->decrement('balance', $this->amount);
            }

            $this->next_due_date = $this->calculateNextDueDate($this->next_due_date);
            $this->last_processed_at = now();
            $this->save();

            return $expense;
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'income',
        'savings_percentage',
        'budget_transportation',
        'budget_food',
        'budget_home_utilities',
        'budget_entertainment',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'income' => 'integer',
            'savings_percentage' => 'integer',
            'budget_transportation' => 'integer',
            'budget_food' => 'integer',
            'budget_home_utilities' => 'integer',
            'budget_entertainment' => 'integer',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('sort_order')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class)->orderByDesc('is_default')->orderBy('id');
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    public function walletTransfers(): HasMany
    {
        return $this->hasMany(WalletTransfer::class);
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class)->orderBy('next_due_date');
    }

    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class)->orderBy('target_date')->orderBy('id');
    }

    /**
     * Ensure the user has at least one starter wallet.
     */
    public function ensureDefaultWallets(): Collection
    {
        $existing = $this->wallets()->get();
        if ($existing->isNotEmpty()) {
            return $existing;
        }

        $this->wallets()->create([
            'name' => 'Main Wallet',
            'type' => 'cash',
            'balance' => 0,
            'color' => 'blue',
            'is_default' => true,
        ]);

        return $this->wallets()->get();
    }

    public function getTotalWalletBalance(): int
    {
        return (int) $this->wallets()->sum('balance');
    }

    /**
     * Ensure the user has starter categories (idempotent for new or legacy accounts).
     */
    public function ensureDefaultCategories(): Collection
    {
        $existing = $this->categories()->get();
        if ($existing->isNotEmpty()) {
            return $existing;
        }

        $defaults = [
            ['slug' => 'transportation', 'name' => 'Transportation',   'color' => 'purple', 'icon' => 'transport',     'budget_percentage' => (int) ($this->budget_transportation ?? 20), 'sort_order' => 1],
            ['slug' => 'food',           'name' => 'Food & Dining',    'color' => 'green',  'icon' => 'food',          'budget_percentage' => (int) ($this->budget_food ?? 35),           'sort_order' => 2],
            ['slug' => 'home_utilities', 'name' => 'Home & Utilities', 'color' => 'orange', 'icon' => 'home',          'budget_percentage' => (int) ($this->budget_home_utilities ?? 30), 'sort_order' => 3],
            ['slug' => 'entertainment',  'name' => 'Entertainment',    'color' => 'pink',   'icon' => 'entertainment', 'budget_percentage' => (int) ($this->budget_entertainment ?? 15),  'sort_order' => 4],
        ];

        foreach ($defaults as $item) {
            $this->categories()->create($item);
        }

        return $this->categories()->get();
    }

    /**
     * Get total budget (income - savings)
     */
    public function getTotalBudget(): float|int
    {
        return $this->income * (100 - $this->savings_percentage) / 100;
    }

    /**
     * Get budget by category slug using the user's dynamic categories.
     */
    public function getCategoryBudget(string $categorySlug): float|int
    {
        $totalBudget = $this->getTotalBudget();
        $cat = $this->ensureDefaultCategories()->firstWhere('slug', $categorySlug);
        $percentage = $cat ? $cat->budget_percentage : 0;

        return $totalBudget * ($percentage / 100);
    }

    /**
     * Get all category budgets keyed by category slug.
     */
    public function getAllCategoryBudgets(): array
    {
        $totalBudget = $this->getTotalBudget();
        $budgets = [];

        foreach ($this->ensureDefaultCategories() as $cat) {
            $budgets[$cat->slug] = $totalBudget * ($cat->budget_percentage / 100);
        }

        return $budgets;
    }

    /**
     * Get category budget percentages keyed by category slug.
     */
    public function getCategoryPercentages(): array
    {
        $percentages = [];

        foreach ($this->ensureDefaultCategories() as $cat) {
            $percentages[$cat->slug] = $cat->budget_percentage;
        }

        return $percentages;
    }
}
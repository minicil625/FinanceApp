<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Income;
use App\Models\RecurringExpense;
use App\Models\SavingsGoal;
use App\Models\Wallet;
use App\Policies\CategoryPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\IncomePolicy;
use App\Policies\RecurringExpensePolicy;
use App\Policies\SavingsGoalPolicy;
use App\Policies\WalletPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Wallet::class, WalletPolicy::class);
        Gate::policy(Income::class, IncomePolicy::class);
        Gate::policy(RecurringExpense::class, RecurringExpensePolicy::class);
        Gate::policy(SavingsGoal::class, SavingsGoalPolicy::class);
    }
}

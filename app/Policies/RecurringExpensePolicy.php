<?php

namespace App\Policies;

use App\Models\RecurringExpense;
use App\Models\User;

class RecurringExpensePolicy
{
    public function update(User $user, RecurringExpense $recurringExpense): bool
    {
        return $recurringExpense->user_id === $user->id;
    }

    public function delete(User $user, RecurringExpense $recurringExpense): bool
    {
        return $recurringExpense->user_id === $user->id;
    }
}

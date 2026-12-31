<?php

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

function makePlanningUser(string $email = 'plan@example.com'): User
{
    $user = User::create([
        'name' => 'Plan User',
        'email' => $email,
        'password' => Hash::make('secret123'),
        'income' => 10000000,
    ]);
    $user->ensureDefaultCategories();
    $user->ensureDefaultWallets();

    return $user;
}

test('recurring bills can be created, paid now, toggled, and auto-processed via daily command', function () {
    $user = makePlanningUser();
    $utilities = $user->categories()->where('slug', 'home_utilities')->firstOrFail();
    $wallet = $user->wallets()->firstOrFail();
    $wallet->update(['balance' => 1000000]);

    $this->actingAs($user)->get(route('planning.index'))->assertOk();

    // Create a monthly recurring bill due today
    $today = now()->toDateString();
    $this->actingAs($user)->post(route('planning.recurring.store'), [
        'title' => 'IndiHome Fiber',
        'amount' => 350000,
        'category_id' => $utilities->id,
        'wallet_id' => $wallet->id,
        'frequency' => 'monthly',
        'next_due_date' => $today,
    ])->assertRedirect(route('planning.index'));

    $bill = RecurringExpense::where('title', 'IndiHome Fiber')->firstOrFail();
    expect($bill->is_active)->toBeTrue();

    // Run scheduled daily command -> auto-logs expense, debits wallet, advances due date by 1 month
    Artisan::call('expenses:process-recurring');

    expect(Expense::where('user_id', $user->id)->where('title', 'IndiHome Fiber')->count())->toBe(1);
    expect($wallet->fresh()->balance)->toBe(650000);
    expect($bill->fresh()->next_due_date->toDateString())->toBe(now()->addMonthNoOverflow()->toDateString());

    // Running again immediately does NOT double-log
    Artisan::call('expenses:process-recurring');
    expect(Expense::where('user_id', $user->id)->where('title', 'IndiHome Fiber')->count())->toBe(1);

    // Toggle pause
    $this->actingAs($user)->post(route('planning.recurring.toggle', $bill))
        ->assertRedirect(route('planning.index'));
    expect($bill->fresh()->is_active)->toBeFalse();

    // Pay Now logs another occurrence
    $this->actingAs($user)->post(route('planning.recurring.pay', $bill))
        ->assertRedirect(route('planning.index'));
    expect(Expense::where('user_id', $user->id)->where('title', 'IndiHome Fiber')->count())->toBe(2);
    expect($wallet->fresh()->balance)->toBe(300000);
});

test('savings goals support deposit/withdraw with wallet sync and policy protection', function () {
    $owner = makePlanningUser('goal-owner@example.com');
    $intruder = makePlanningUser('goal-intruder@example.com');
    $wallet = $owner->wallets()->firstOrFail();
    $wallet->update(['balance' => 2000000]);

    $this->actingAs($owner)->post(route('planning.goals.store'), [
        'name' => 'Emergency Fund',
        'target_amount' => 10000000,
        'current_amount' => 1000000,
        'target_date' => '2027-12-31',
        'color' => 'green',
    ])->assertRedirect(route('planning.index'));

    $goal = SavingsGoal::where('name', 'Emergency Fund')->firstOrFail();
    expect($goal->progressPercentage())->toBe(10.0);

    // Deposit 1,500,000 from wallet
    $this->actingAs($owner)->post(route('planning.goals.contribute', $goal), [
        'amount' => 1500000,
        'action' => 'deposit',
        'wallet_id' => $wallet->id,
    ])->assertRedirect(route('planning.index'));

    expect($goal->fresh()->current_amount)->toBe(2500000);
    expect($goal->fresh()->progressPercentage())->toBe(25.0);
    expect($wallet->fresh()->balance)->toBe(500000);

    // Withdraw 500,000 back to wallet
    $this->actingAs($owner)->post(route('planning.goals.contribute', $goal), [
        'amount' => 500000,
        'action' => 'withdraw',
        'wallet_id' => $wallet->id,
    ])->assertRedirect(route('planning.index'));

    expect($goal->fresh()->current_amount)->toBe(2000000);
    expect($wallet->fresh()->balance)->toBe(1000000);

    // Intruder gets 403
    $this->actingAs($intruder)->post(route('planning.goals.destroy', $goal))->assertForbidden();
});

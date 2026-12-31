<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('dashboard aggregates monthly budget, custom category spending, and 6-month trend series', function () {
    $user = User::create([
        'name' => 'Dashboard User',
        'email' => 'dash@example.com',
        'password' => Hash::make('secret123'),
        'income' => 10000000,
        'savings_percentage' => 20, // spendable = 8,000,000
    ]);
    $user->ensureDefaultCategories();

    $custom = $user->categories()->create([
        'name' => 'Education',
        'slug' => 'education',
        'color' => 'blue',
        'icon' => 'education',
        'budget_percentage' => 10,
        'sort_order' => 5,
    ]);
    $food = $user->categories()->where('slug', 'food')->firstOrFail();
    $food->update(['budget_percentage' => 25]);

    $now = now();

    Expense::create([
        'user_id' => $user->id,
        'title' => 'Online Course',
        'category_id' => $custom->id,
        'category' => $custom->slug,
        'amount' => 400000,
        'expense_date' => $now->format('Y-m-d'),
    ]);

    Expense::create([
        'user_id' => $user->id,
        'title' => 'Groceries',
        'category_id' => $food->id,
        'category' => $food->slug,
        'amount' => 1000000,
        'expense_date' => $now->format('Y-m-d'),
    ]);

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertOk()
        ->assertViewHas('totalBudget', 8000000)
        ->assertViewHas('totalSpent', 1400000)
        ->assertViewHas('remainingBudget', 6600000)
        ->assertSee('Education');

    $categorySpending = $response->viewData('categorySpending');
    expect($categorySpending[$custom->id]['spent'])->toBe(400000);
    expect($categorySpending[$custom->id]['budget'])->toEqual(800000);
    expect($categorySpending[$custom->id]['percentage'])->toEqual(50);

    $chartData = $response->viewData('chartData');
    expect($chartData['labels'])->toHaveCount(6);
    expect($chartData['series'])->toHaveCount(5);
});

test('dashboard shows zero-income onboarding banner when income is zero', function () {
    $user = User::create([
        'name' => 'New User',
        'email' => 'zero@example.com',
        'password' => Hash::make('secret123'),
        'income' => 0,
        'savings_percentage' => 20,
    ]);
    $user->ensureDefaultCategories();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee(__('messages.onboarding_income_title'));
});

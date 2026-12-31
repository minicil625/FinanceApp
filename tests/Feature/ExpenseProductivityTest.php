<?php

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function createProdUser(): User
{
    $user = User::create([
        'name' => 'Prod User',
        'email' => 'prod@example.com',
        'password' => Hash::make('secret123'),
        'income' => 10000000,
        'savings_percentage' => 20,
    ]);
    $user->ensureDefaultCategories();
    $user->ensureDefaultWallets();

    return $user;
}

test('expenses support keyword search, sorting, and pagination at 12 per page', function () {
    $user = createProdUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    for ($i = 1; $i <= 14; $i++) {
        Expense::create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'category' => $food->slug,
            'title' => "Meal #{$i}",
            'details' => $i === 1 ? 'Special Sushi Platter' : 'Regular lunch',
            'amount' => $i * 10000,
            'expense_date' => sprintf('2026-12-%02d', $i),
        ]);
    }

    // Page 1 has 12 items, page 2 has 2 items
    $page1 = $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 12, 'year' => 2026]))
        ->assertOk();
    expect($page1->viewData('expenses')->count())->toBe(12);
    expect($page1->viewData('expenses')->total())->toBe(14);

    // Keyword search matches details
    $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 12, 'year' => 2026, 'search' => 'Sushi']))
        ->assertOk()
        ->assertSee('Meal #1')
        ->assertDontSee('Meal #2');

    // Sorting by amount ascending puts Meal #1 first
    $sorted = $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 12, 'year' => 2026, 'sort' => 'amount_asc']))
        ->assertOk();
    expect($sorted->viewData('expenses')->first()->title)->toBe('Meal #1');
});

test('csv export sanitizes formula injection and printable report renders cleanly', function () {
    $user = createProdUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    Expense::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'category' => $food->slug,
        'title' => '=CMD("calc")',
        'details' => 'Coffee & toast',
        'amount' => 42000,
        'expense_date' => '2026-12-10',
    ]);

    $csv = $this->actingAs($user)
        ->get(route('expenses.export.csv', ['month' => 12, 'year' => 2026]))
        ->assertOk();

    $content = $csv->streamedContent();
    expect($content)->toContain('"\'=CMD(""calc"")"');
    expect($content)->toContain('42000');

    $this->actingAs($user)
        ->get(route('expenses.export.report', ['month' => 12, 'year' => 2026]))
        ->assertOk()
        ->assertSee('42.000')
        ->assertSee(__('messages.monthly_report_title'));
});

test('expense create, update, and delete synchronize linked wallet balance atomically', function () {
    $user = createProdUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();
    $wallet = $user->wallets()->firstOrFail();
    $wallet->update(['balance' => 500000]);

    // Store debits wallet
    $this->actingAs($user)->post(route('expenses.store'), [
        'title' => 'Groceries',
        'category_id' => $food->id,
        'wallet_id' => $wallet->id,
        'amount' => 150000,
        'expense_date' => '2026-12-15',
    ])->assertRedirect(route('expenses.index'));

    expect($wallet->fresh()->balance)->toBe(350000);

    // Update adjusts wallet delta (+50,000 more spent -> 300,000)
    $expense = Expense::where('title', 'Groceries')->firstOrFail();
    $this->actingAs($user)->post(route('expenses.update', $expense), [
        'title' => 'Groceries',
        'category_id' => $food->id,
        'wallet_id' => $wallet->id,
        'amount' => 200000,
        'expense_date' => '2026-12-15',
    ])->assertRedirect(route('expenses.index'));

    expect($wallet->fresh()->balance)->toBe(300000);

    // Delete refunds wallet back to 500,000
    $this->actingAs($user)->post(route('expenses.destroy', $expense))
        ->assertRedirect(route('expenses.index'));

    expect($wallet->fresh()->balance)->toBe(500000);
});

test('forMonth range scope includes boundary dates and malformed month/year params clamp cleanly', function () {
    $user = createProdUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    Expense::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'category' => $food->slug,
        'title' => 'New Years Eve Dinner',
        'amount' => 120000,
        'expense_date' => '2026-12-31 23:30:00',
    ]);

    Expense::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'category' => $food->slug,
        'title' => 'Next Year Coffee',
        'amount' => 40000,
        'expense_date' => '2027-01-01 08:00:00',
    ]);

    $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 12, 'year' => 2026]))
        ->assertOk()
        ->assertSee('New Years Eve Dinner')
        ->assertDontSee('Next Year Coffee');

    $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 99, 'year' => 1900]))
        ->assertOk()
        ->assertDontSee('messages.month_99');
});

<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\ReceiptParserService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

function makeApiUser(string $email = 'api@example.com'): User
{
    $user = User::create([
        'name' => 'API User',
        'email' => $email,
        'password' => Hash::make('secret123'),
        'income' => 10000000,
        'savings_percentage' => 20,
    ]);
    $user->ensureDefaultCategories();
    $user->ensureDefaultWallets();

    return $user;
}

test('dashboard computes month-over-month delta and bilingual AI monthly insights work with Groq or fallback', function () {
    $user = makeApiUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    $now = now();
    $lastMonth = $now->copy()->startOfMonth()->subMonth();

    // Last month spent 1,000,000; this month spent 750,000 => -25% MoM
    Expense::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'category' => $food->slug,
        'title' => 'Last Month Groceries',
        'amount' => 1000000,
        'expense_date' => $lastMonth->format('Y-m-d'),
    ]);

    Expense::create([
        'user_id' => $user->id,
        'category_id' => $food->id,
        'category' => $food->slug,
        'title' => 'This Month Groceries',
        'amount' => 750000,
        'expense_date' => $now->format('Y-m-d'),
    ]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertViewHas('momDeltaPercent', -25.0)
        ->assertSee('-25%');

    // Deterministic fallback when no Groq key configured (Indonesian locale)
    config()->set('services.groq.api_key', null);
    $this->actingAs($user)
        ->withSession(['locale' => 'id'])
        ->postJson(route('home.aiInsights'))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('insight.source', 'smart_summary');

    // Mocked Groq LLM response (English locale)
    config()->set('services.groq.api_key', 'test-groq-key');
    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'summary' => 'Great job cutting spending by 25% compared to last month.',
                        'highlights' => ['Food spending is well within budget.'],
                        'tip' => 'Move Rp 250.000 into your Emergency Fund.',
                    ]),
                ],
            ]],
        ], 200),
    ]);

    $this->actingAs($user)
        ->withSession(['locale' => 'en'])
        ->postJson(route('home.aiInsights'))
        ->assertOk()
        ->assertJsonPath('insight.source', 'ai')
        ->assertJsonPath('insight.summary', 'Great job cutting spending by 25% compared to last month.');
});

test('upgraded receipt parser extracts purchase date and itemized details', function () {
    $service = new ReceiptParserService();
    $extracted = $service->extractDataFromText("Kopi Kenangan\n15/12/2026\n2x Kopi Susu\n1x Roti Bakar\nTotal Rp 78.000");

    expect($extracted['success'])->toBeTrue();
    expect($extracted['amount'])->toBe(78000);
    expect($extracted['expense_date'])->toBe('2026-12-15');
    expect($extracted['details'])->toContain('2x Kopi Susu');
});

test('sanctum api v1 authenticates, returns dashboard/expenses, enforces policies, and revokes token on logout', function () {
    $user = makeApiUser('sanctum@example.com');
    $other = makeApiUser('other-api@example.com');
    $food = $user->categories()->where('slug', 'food')->firstOrFail();
    $wallet = $user->wallets()->firstOrFail();
    $wallet->update(['balance' => 500000]);

    // Unauthenticated API access returns 401
    $this->getJson('/api/v1/dashboard')->assertUnauthorized();

    // Login via Sanctum API v1
    $loginRes = $this->postJson('/api/v1/auth/login', [
        'email' => 'sanctum@example.com',
        'password' => 'secret123',
        'device_name' => 'pixel-phone',
    ])->assertOk()->assertJsonStructure(['token', 'token_type', 'user']);

    $token = $loginRes->json('token');

    // Create expense via API v1 (debits wallet)
    $created = $this->withToken($token)->postJson('/api/v1/expenses', [
        'title' => 'API Coffee',
        'details' => '1x Americano',
        'category_id' => $food->id,
        'wallet_id' => $wallet->id,
        'amount' => 35000,
        'expense_date' => now()->format('Y-m-d'),
    ])->assertCreated();

    $expenseId = $created->json('id');
    expect($wallet->fresh()->balance)->toBe(465000);

    // Dashboard & list endpoints
    $this->withToken($token)->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('total_spent', 35000)
        ->assertJsonPath('total_wallet_balance', 465000);

    $this->withToken($token)->getJson('/api/v1/expenses')
        ->assertOk()
        ->assertJsonPath('total', 1);

    // Other user's token gets 403 deleting owner's expense
    auth()->forgetGuards();
    $otherToken = $other->createToken('other-device')->plainTextToken;
    $this->withToken($otherToken)->deleteJson("/api/v1/expenses/{$expenseId}")
        ->assertForbidden();

    // Owner deletes expense via API (refunds wallet)
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson("/api/v1/expenses/{$expenseId}")
        ->assertOk()
        ->assertJsonPath('deleted', true);
    expect($wallet->fresh()->balance)->toBe(500000);

    // Logout revokes token
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

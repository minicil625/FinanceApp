<?php

use App\Models\Expense;
use App\Models\User;
use App\Services\ReceiptParserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function createTestUser(string $email = 'alice@example.com', int $income = 10000000): User
{
    $user = User::create([
        'name' => explode('@', $email)[0],
        'email' => $email,
        'password' => Hash::make('secret123'),
        'income' => $income,
        'savings_percentage' => 20,
    ]);
    $user->ensureDefaultCategories();

    return $user;
}

test('user can create, filter, update, and delete expenses with dynamic categories', function () {
    $user = createTestUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();
    $transport = $user->categories()->where('slug', 'transportation')->firstOrFail();

    // Create food expense
    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Lunch at Warteg',
            'details' => 'Nasi + Ayam',
            'category_id' => $food->id,
            'amount' => 35000,
            'expense_date' => '2026-12-15',
        ])
        ->assertRedirect(route('expenses.index'));

    // Create transport expense
    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Grab Ride',
            'category_id' => $transport->id,
            'amount' => 45000,
            'expense_date' => '2026-12-16',
        ])
        ->assertRedirect(route('expenses.index'));

    $expense = Expense::where('title', 'Lunch at Warteg')->firstOrFail();
    expect($expense->category_id)->toBe($food->id);
    expect($expense->category)->toBe('food');

    // Filter by category_id
    $this->actingAs($user)
        ->get(route('expenses.index', ['month' => 12, 'year' => 2026, 'category' => $food->id]))
        ->assertOk()
        ->assertSee('Lunch at Warteg')
        ->assertDontSee('Grab Ride');

    // Update expense
    $this->actingAs($user)
        ->post(route('expenses.update', $expense), [
            'title' => 'Dinner at Warteg',
            'category_id' => $food->id,
            'amount' => 50000,
            'expense_date' => '2026-12-15',
        ])
        ->assertRedirect(route('expenses.index'));

    expect($expense->fresh()->title)->toBe('Dinner at Warteg');
    expect($expense->fresh()->amount)->toBe(50000);

    // Delete expense
    $this->actingAs($user)
        ->post(route('expenses.destroy', $expense))
        ->assertRedirect(route('expenses.index'));

    expect(Expense::find($expense->id))->toBeNull();
});

test('expense policy blocks other users with 403 on edit, update, delete, and private receipt', function () {
    Storage::fake('local');

    $owner = createTestUser('owner@example.com');
    $intruder = createTestUser('intruder@example.com');
    $food = $owner->categories()->where('slug', 'food')->firstOrFail();

    Storage::disk('local')->put('receipts/private.jpg', 'fake-image-bytes');

    $expense = Expense::create([
        'user_id' => $owner->id,
        'title' => 'Private Lunch',
        'category_id' => $food->id,
        'category' => $food->slug,
        'amount' => 75000,
        'receipt' => 'receipts/private.jpg',
        'expense_date' => '2026-12-10',
    ]);

    // Owner can view receipt
    $this->actingAs($owner)
        ->get(route('expenses.receipt', $expense))
        ->assertOk();

    // Intruder gets 403 on all actions
    $this->actingAs($intruder)->get(route('expenses.edit', $expense))->assertForbidden();
    $this->actingAs($intruder)->get(route('expenses.receipt', $expense))->assertForbidden();
    $this->actingAs($intruder)->post(route('expenses.destroy', $expense))->assertForbidden();
    $this->actingAs($intruder)->post(route('expenses.update', $expense), [
        'title' => 'Hacked',
        'category_id' => $intruder->categories()->first()->id,
        'amount' => 1,
        'expense_date' => '2026-12-10',
    ])->assertForbidden();

    expect($expense->fresh()->title)->toBe('Private Lunch');
});

test('receipt upload rejects disallowed file types on store and parse endpoints', function () {
    Storage::fake('local');

    $user = createTestUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    $malicious = UploadedFile::fake()->create('payload.html', 10, 'text/html');

    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Bad Upload',
            'category_id' => $food->id,
            'amount' => 10000,
            'expense_date' => '2026-12-10',
            'receipt' => $malicious,
        ])
        ->assertSessionHasErrors('receipt');

    $this->actingAs($user)
        ->postJson(route('expenses.parseReceipt'), [
            'receipt' => UploadedFile::fake()->create('script.php', 5, 'application/x-httpd-php'),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('receipt');
});

test('temp_receipt_path blocks directory traversal and cross-session hijacking', function () {
    Storage::fake('local');

    $user = createTestUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    Storage::disk('local')->put('temp_receipts/someone_elses.jpg', 'secret');
    Storage::disk('local')->put('secrets.txt', 'do-not-move');

    // Attempt traversal
    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Traversal Attempt',
            'category_id' => $food->id,
            'amount' => 10000,
            'expense_date' => '2026-12-10',
            'temp_receipt_path' => '../secrets.txt',
        ])
        ->assertRedirect(route('expenses.index'));

    // Attempt cross-session hijacking (no pending_receipt_path in session)
    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Hijack Attempt',
            'category_id' => $food->id,
            'amount' => 10000,
            'expense_date' => '2026-12-10',
            'temp_receipt_path' => 'temp_receipts/someone_elses.jpg',
        ])
        ->assertRedirect(route('expenses.index'));

    expect(Expense::where('title', 'Traversal Attempt')->first()->receipt)->toBeNull();
    expect(Expense::where('title', 'Hijack Attempt')->first()->receipt)->toBeNull();
    Storage::disk('local')->assertExists('secrets.txt');
    Storage::disk('local')->assertExists('temp_receipts/someone_elses.jpg');
});

test('session-bound AI receipt parse moves receipt to private storage and cleans up on remove or delete', function () {
    Storage::fake('local');

    $user = createTestUser();
    $food = $user->categories()->where('slug', 'food')->firstOrFail();

    $mock = Mockery::mock(ReceiptParserService::class);
    $mock->shouldReceive('parseReceipt')
        ->once()
        ->andReturn([
            'success' => true,
            'title' => 'Starbucks Purchase',
            'category' => 'food',
            'amount' => 65000,
        ]);
    $this->app->instance(ReceiptParserService::class, $mock);

    $parseResponse = $this->actingAs($user)
        ->postJson(route('expenses.parseReceipt'), [
            'receipt' => UploadedFile::fake()->image('coffee.jpg'),
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.category_id', $food->id);

    $tempPath = $parseResponse->json('temp_path');
    Storage::disk('local')->assertExists($tempPath);

    // Store expense using the session-bound temp_path
    $this->actingAs($user)
        ->post(route('expenses.store'), [
            'title' => 'Starbucks Purchase',
            'category_id' => $food->id,
            'amount' => 65000,
            'expense_date' => '2026-12-20',
            'temp_receipt_path' => $tempPath,
        ])
        ->assertRedirect(route('expenses.index'));

    $expense = Expense::where('title', 'Starbucks Purchase')->firstOrFail();
    expect($expense->receipt)->toStartWith('receipts/');
    Storage::disk('local')->assertMissing($tempPath);
    Storage::disk('local')->assertExists($expense->receipt);

    // Remove receipt via edit form
    $storedPath = $expense->receipt;
    $this->actingAs($user)
        ->post(route('expenses.update', $expense), [
            'title' => 'Starbucks Purchase',
            'category_id' => $food->id,
            'amount' => 65000,
            'expense_date' => '2026-12-20',
            'remove_receipt' => '1',
        ])
        ->assertRedirect(route('expenses.index'));

    expect($expense->fresh()->receipt)->toBeNull();
    Storage::disk('local')->assertMissing($storedPath);
});

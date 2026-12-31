<?php

use App\Models\Income;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Hash;

function makeWalletUser(string $email = 'wallet@example.com'): User
{
    $user = User::create([
        'name' => 'Wallet User',
        'email' => $email,
        'password' => Hash::make('secret123'),
        'income' => 10000000,
    ]);
    $user->ensureDefaultCategories();
    $user->ensureDefaultWallets();

    return $user;
}

test('user can manage wallets, log real income, and transfer funds atomically', function () {
    $user = makeWalletUser();
    $mainWallet = $user->wallets()->firstOrFail();
    $mainWallet->update(['balance' => 1000000]);

    $this->actingAs($user)->get(route('wallets.index'))->assertOk();

    // Add second wallet (e-wallet)
    $this->actingAs($user)->post(route('wallets.store'), [
        'name' => 'GoPay',
        'type' => 'ewallet',
        'balance' => 250000,
        'color' => 'cyan',
    ])->assertRedirect(route('wallets.index'));

    $gopay = $user->wallets()->where('name', 'GoPay')->firstOrFail();
    expect($gopay->balance)->toBe(250000);

    // Log income into Main Wallet (+5,000,000 -> 6,000,000)
    $this->actingAs($user)->post(route('incomes.store'), [
        'source' => 'Monthly Salary',
        'amount' => 5000000,
        'wallet_id' => $mainWallet->id,
        'income_date' => '2026-12-01',
    ])->assertRedirect(route('wallets.index'));

    expect($mainWallet->fresh()->balance)->toBe(6000000);

    // Transfer 1,000,000 from Main Wallet to GoPay
    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $mainWallet->id,
        'to_wallet_id' => $gopay->id,
        'amount' => 1000000,
        'transfer_date' => '2026-12-05',
        'notes' => 'Top up GoPay',
    ])->assertRedirect(route('wallets.index'));

    expect($mainWallet->fresh()->balance)->toBe(5000000);
    expect($gopay->fresh()->balance)->toBe(1250000);

    // Reject transfer to the same wallet (isolated inside transferCreate error bag)
    $this->actingAs($user)->post(route('transfers.store'), [
        'from_wallet_id' => $mainWallet->id,
        'to_wallet_id' => $mainWallet->id,
        'amount' => 50000,
        'transfer_date' => '2026-12-05',
    ])->assertSessionHasErrors('to_wallet_id', null, 'transferCreate');

    // Out-of-range month/year query params clamp safely instead of rendering broken labels
    $this->actingAs($user)
        ->get(route('wallets.index', ['month' => 99, 'year' => 9999]))
        ->assertOk()
        ->assertDontSee('messages.month_99');

    // Deleting income reverses wallet balance (-5,000,000 -> 0)
    $income = Income::where('source', 'Monthly Salary')->firstOrFail();
    $this->actingAs($user)->post(route('incomes.destroy', $income))
        ->assertRedirect(route('wallets.index'));
    expect($mainWallet->fresh()->balance)->toBe(0);
});

test('wallet and income policies block cross-user actions and prevent deleting last wallet', function () {
    $owner = makeWalletUser('w-owner@example.com');
    $intruder = makeWalletUser('w-intruder@example.com');

    $ownerWallet = $owner->wallets()->firstOrFail();
    $ownerIncome = $owner->incomes()->create([
        'wallet_id' => $ownerWallet->id,
        'source' => 'Bonus',
        'amount' => 500000,
        'income_date' => '2026-12-10',
    ]);

    // Cross-user 403
    $this->actingAs($intruder)->post(route('wallets.destroy', $ownerWallet))->assertForbidden();
    $this->actingAs($intruder)->post(route('incomes.destroy', $ownerIncome))->assertForbidden();

    // Owner cannot delete last remaining wallet
    $this->actingAs($owner)->post(route('wallets.destroy', $ownerWallet))
        ->assertRedirect(route('wallets.index'))
        ->assertSessionHas('error');
    expect(Wallet::find($ownerWallet->id))->not->toBeNull();

    // Owner can edit wallet; intruder gets 403
    $this->actingAs($intruder)->post(route('wallets.update', $ownerWallet), [
        'name' => 'Hacked',
        'type' => 'cash',
        'balance' => 0,
        'color' => 'red',
    ])->assertForbidden();

    $this->actingAs($owner)->post(route('wallets.update', $ownerWallet), [
        'name' => 'BCA Main',
        'type' => 'bank',
        'balance' => 2500000,
        'color' => 'purple',
    ])->assertRedirect(route('wallets.index'));

    expect($ownerWallet->fresh()->name)->toBe('BCA Main');
    expect($ownerWallet->fresh()->type)->toBe('bank');
    expect($ownerWallet->fresh()->balance)->toBe(2500000);
});

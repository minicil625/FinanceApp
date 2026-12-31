<?php

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function makeProfileUser(string $email = 'profile@example.com'): User
{
    $user = User::create([
        'name' => 'Profile User',
        'email' => $email,
        'password' => Hash::make('secret123'),
        'income' => 10000000,
        'savings_percentage' => 20,
    ]);
    $user->ensureDefaultCategories();

    return $user;
}

test('user can create custom category and allocate 100 percent budgets across all categories', function () {
    $user = makeProfileUser();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Profile User');

    // Create custom category
    $this->actingAs($user)
        ->post(route('profile.categories.store'), [
            'category_name' => 'Health & Medical',
            'category_color' => 'cyan',
            'category_icon' => 'health',
        ])
        ->assertRedirect(route('profile.edit'));

    $health = $user->categories()->where('slug', 'health_medical')->first();
    expect($health)->not->toBeNull();
    expect($health->color)->toBe('cyan');
    expect($health->budget_percentage)->toBe(0);

    // Reject budget split not totaling 100%
    $categories = $user->categories()->get();
    $invalidBudgets = $categories->mapWithKeys(fn ($c) => [$c->id => 10])->all();

    $this->actingAs($user)
        ->post(route('profile.update.categories'), ['budgets' => $invalidBudgets])
        ->assertSessionHasErrors('budget_total');

    // Accept valid 100% split across 5 categories (20% each)
    $validBudgets = $categories->mapWithKeys(fn ($c) => [$c->id => 20])->all();

    $this->actingAs($user)
        ->post(route('profile.update.categories'), ['budgets' => $validBudgets])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect((int) $user->categories()->sum('budget_percentage'))->toBe(100);
    expect($health->fresh()->budget_percentage)->toBe(20);
});

test('deleting a category reassigns its expenses and transfers budget percentage safely', function () {
    $user = makeProfileUser();
    $entertainment = $user->categories()->where('slug', 'entertainment')->firstOrFail();

    $expense = Expense::create([
        'user_id' => $user->id,
        'title' => 'Cinema Ticket',
        'category_id' => $entertainment->id,
        'category' => $entertainment->slug,
        'amount' => 100000,
        'expense_date' => '2026-12-10',
    ]);

    $this->actingAs($user)
        ->post(route('profile.categories.destroy', $entertainment))
        ->assertRedirect(route('profile.edit'));

    expect(Category::find($entertainment->id))->toBeNull();
    expect((int) $user->categories()->sum('budget_percentage'))->toBe(100);

    $reassigned = $expense->fresh();
    expect($reassigned->category_id)->not->toBeNull();
    expect($reassigned->category_id)->not->toBe($entertainment->id);
    expect($user->categories()->where('id', $reassigned->category_id)->exists())->toBeTrue();
});

test('user cannot delete their last remaining category and cannot delete another users category', function () {
    $user = makeProfileUser('solo@example.com');
    $other = makeProfileUser('other@example.com');

    // Policy blocks cross-user category deletion
    $otherCategory = $other->categories()->firstOrFail();
    $this->actingAs($user)
        ->post(route('profile.categories.destroy', $otherCategory))
        ->assertForbidden();

    // Delete down to 1 category
    $cats = $user->categories()->get();
    foreach ($cats->slice(1) as $cat) {
        $this->actingAs($user)->post(route('profile.categories.destroy', $cat));
    }
    expect($user->categories()->count())->toBe(1);

    // Attempt to delete the last remaining category
    $lastCat = $user->categories()->firstOrFail();
    $this->actingAs($user)
        ->post(route('profile.categories.destroy', $lastCat))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('error');

    expect($user->categories()->count())->toBe(1);
});

test('user can update personal info, financial settings, and password', function () {
    $user = makeProfileUser('update@example.com');
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)
        ->post(route('profile.update.personal'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->name)->toBe('Updated Name');
    expect($user->fresh()->email)->toBe('updated@example.com');
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $this->actingAs($user)
        ->post(route('profile.update.financial'), [
            'income' => 15000000,
            'savings_percentage' => 30,
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh()->income)->toBe(15000000);
    expect($user->fresh()->getTotalBudget())->toEqual(10500000);

    // Reject incorrect current password
    $this->actingAs($user)
        ->post(route('profile.update.password'), [
            'current_password' => 'wrong',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])
        ->assertSessionHasErrors('current_password');

    // Accept valid password change
    $this->actingAs($user)
        ->post(route('profile.update.password'), [
            'current_password' => 'secret123',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Hash::check('newpass123', $user->fresh()->password))->toBeTrue();
});

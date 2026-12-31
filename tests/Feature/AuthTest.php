<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

test('guests are redirected to login for protected routes', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('expenses.index'))->assertRedirect(route('login'));
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});

test('user can register and receives 4 default categories summing to 100 percent', function () {
    $response = $this->post(route('register.post'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'income' => 10000000,
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticated();

    $user = User::where('email', 'budi@example.com')->firstOrFail();
    expect($user->income)->toBe(10000000);
    expect($user->categories()->count())->toBe(4);
    expect((int) $user->categories()->sum('budget_percentage'))->toBe(100);
});

test('user can login with remember me and authenticated users are redirected away from guest pages', function () {
    $user = User::create([
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'password' => Hash::make('password123'),
        'income' => 8000000,
    ]);

    $response = $this->post(route('login.post'), [
        'email' => 'siti@example.com',
        'password' => 'password123',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->not->toBeNull();

    // Authenticated user visiting /login should be redirected to /home
    $this->get(route('login'))->assertRedirect(route('home'));
});

test('login fails with invalid credentials', function () {
    User::create([
        'name' => 'Andi',
        'email' => 'andi@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    $response = $this->from(route('login'))->post(route('login.post'), [
        'email' => 'andi@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('logout clears authentication while preserving chosen locale', function () {
    $user = User::create([
        'name' => 'Rina',
        'email' => 'rina@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['locale' => 'id'])
        ->post(route('logout'));

    $response->assertRedirect(route('welcome'));
    $this->assertGuest();
    expect(session('locale'))->toBe('id');
});

test('forgot password and reset password flow updates user password', function () {
    $user = User::create([
        'name' => 'Dewa',
        'email' => 'dewa@example.com',
        'password' => Hash::make('oldpassword'),
    ]);

    $this->get(route('password.request'))->assertOk();

    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee($user->email);

    $response = $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newsecret123',
        'password_confirmation' => 'newsecret123',
    ]);

    $response->assertRedirect(route('login'));
    expect(Hash::check('newsecret123', $user->fresh()->password))->toBeTrue();
});

test('email verification notice, resend, and signed verification link work cleanly', function () {
    \Illuminate\Support\Facades\Notification::fake();

    $user = User::create([
        'name' => 'Verify User',
        'email' => 'verify@example.com',
        'password' => Hash::make('secret123'),
    ]);

    expect($user->hasVerifiedEmail())->toBeFalse();

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee(__('messages.verify_email_title'));

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect();

    \Illuminate\Support\Facades\Notification::assertSentTo(
        $user,
        \Illuminate\Auth\Notifications\VerifyEmail::class
    );

    $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
    );

    $this->actingAs($user)
        ->get($signedUrl)
        ->assertRedirect(route('home'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

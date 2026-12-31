@extends('layouts.app')
@section('title', __('messages.register_title'))

@section('content')
<div class="flex items-center justify-center py-4 sm:py-8">
    <div class="w-full max-w-md">

        <!-- Register Card -->
        <div class="bg-[var(--surface)] rounded-3xl shadow-xl border border-[var(--border)] overflow-hidden">

            <!-- Header with Icon -->
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-7 text-center relative overflow-hidden text-white">
                <div class="absolute top-0 right-0 w-36 h-36 bg-white/10 rounded-full -mr-16 -mt-16" aria-hidden="true"></div>
                <div class="absolute bottom-0 left-0 w-28 h-28 bg-white/10 rounded-full -ml-14 -mb-14" aria-hidden="true"></div>

                <div class="relative z-10">
                    <div class="w-14 h-14 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold mb-1">
                        {{ __('messages.register_title') }}
                    </h1>
                    <p class="text-sm text-blue-100">Create your account to get started</p>
                </div>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('register.post') }}" class="p-6 sm:p-7 space-y-4">
                @csrf

                <!-- Name Field -->
                <div class="space-y-1.5">
                    <label for="reg-name" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.name') }}
                    </label>
                    <input
                        id="reg-name"
                        name="name"
                        type="text"
                        autocomplete="name"
                        required
                        value="{{ old('name') }}"
                        placeholder="John Doe"
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('name')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email Field -->
                <div class="space-y-1.5">
                    <label for="reg-email" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.email') }}
                    </label>
                    <input
                        id="reg-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('email')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label for="reg-password" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.password') }}
                    </label>
                    <input
                        id="reg-password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        placeholder="••••••••"
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('password')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password Field -->
                <div class="space-y-1.5">
                    <label for="reg-password-confirm" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.confirm_password') }}
                    </label>
                    <input
                        id="reg-password-confirm"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        placeholder="••••••••"
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                </div>

                <!-- Income Field -->
                <div class="space-y-1.5">
                    <label for="reg-income" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.monthly_income') }} ({{ __('messages.optional') }})
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <span class="text-[var(--text-muted)] text-sm font-semibold">Rp</span>
                        </div>
                        <input
                            id="reg-income"
                            name="income"
                            type="number"
                            value="{{ old('income') }}"
                            placeholder="e.g., 5000000"
                            min="0"
                            step="1"
                            class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                        >
                    </div>
                    <p class="text-xs text-[var(--text-muted)]">You can set this up later in your profile</p>
                    @error('income')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md mt-2">
                    {{ __('messages.register_button') }}
                </button>

                <!-- Divider -->
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-[var(--border)]"></div>
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="px-3 bg-[var(--surface)] text-[var(--text-muted)]">Already have an account?</span>
                    </div>
                </div>

                <!-- Login Link -->
                <a href="{{ route('login') }}"
                   class="block w-full text-center bg-[var(--surface-muted)] text-[var(--text)] px-6 py-3.5 rounded-xl font-semibold text-sm hover:opacity-85 transition-opacity">
                    {{ __('messages.login_link') }}
                </a>

            </form>
        </div>

        <!-- Additional Info -->
        <div class="text-center mt-5">
            <p class="text-xs sm:text-sm text-[var(--text-muted)]">
                By registering, you agree to our
                <a href="#" class="text-blue-500 hover:underline font-medium">Terms of Service</a>
                and
                <a href="#" class="text-blue-500 hover:underline font-medium">Privacy Policy</a>
            </p>
        </div>
    </div>
</div>
@endsection
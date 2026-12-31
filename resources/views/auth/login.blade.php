@extends('layouts.app')
@section('title', __('messages.login'))

@section('content')
<div class="flex items-center justify-center py-4 sm:py-8">
    <div class="w-full max-w-md">

        <!-- Login Card -->
        <div class="bg-[var(--surface)] rounded-3xl shadow-xl border border-[var(--border)] overflow-hidden">

            <!-- Header with Icon -->
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-7 text-center relative overflow-hidden text-white">
                <div class="absolute top-0 right-0 w-36 h-36 bg-white/10 rounded-full -mr-16 -mt-16" aria-hidden="true"></div>
                <div class="absolute bottom-0 left-0 w-28 h-28 bg-white/10 rounded-full -ml-14 -mb-14" aria-hidden="true"></div>

                <div class="relative z-10">
                    <div class="w-14 h-14 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-bold mb-1">
                        {{ __('messages.login') }}
                    </h1>
                    <p class="text-sm text-blue-100">Welcome back! Please enter your details</p>
                </div>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('login.post') }}" class="p-6 sm:p-7 space-y-5">
                @csrf

                <!-- Email Field -->
                <div class="space-y-1.5">
                    <label for="login-email" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.email') }}
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                            </svg>
                        </div>
                        <input
                            id="login-email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            required
                            value="{{ old('email') }}"
                            placeholder="you@example.com"
                            class="app-input w-full pl-11 pr-4 py-3 rounded-xl text-sm"
                        >
                    </div>
                    @error('email')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label for="login-password" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.password') }}
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-5 h-5 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <input
                            id="login-password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="••••••••"
                            class="app-input w-full pl-11 pr-4 py-3 rounded-xl text-sm"
                        >
                    </div>
                    @error('password')
                        <p class="text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md">
                    {{ __('messages.login_button') }}
                </button>

                <!-- Divider -->
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-[var(--border)]"></div>
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="px-3 bg-[var(--surface)] text-[var(--text-muted)]">Don't have an account?</span>
                    </div>
                </div>

                <!-- Register Link -->
                <a href="{{ route('register') }}"
                   class="block w-full text-center bg-[var(--surface-muted)] text-[var(--text)] px-6 py-3.5 rounded-xl font-semibold text-sm hover:opacity-85 transition-opacity">
                    {{ __('messages.register') }}
                </a>

            </form>
        </div>

        <!-- Additional Info -->
        <div class="text-center mt-5">
            <p class="text-xs sm:text-sm text-[var(--text-muted)]">
                By continuing, you agree to our
                <a href="#" class="text-blue-500 hover:underline font-medium">Terms of Service</a>
                and
                <a href="#" class="text-blue-500 hover:underline font-medium">Privacy Policy</a>
            </p>
        </div>
    </div>
</div>
@endsection
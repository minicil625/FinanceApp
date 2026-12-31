@extends('layouts.app')
@section('title', __('messages.reset_password_title'))

@section('content')
<div class="flex items-center justify-center py-4 sm:py-8">
    <div class="w-full max-w-md">
        <div class="bg-[var(--surface)] rounded-3xl shadow-xl border border-[var(--border)] overflow-hidden">
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-7 text-center text-white">
                <h1 class="text-2xl font-bold mb-1">{{ __('messages.reset_password_title') }}</h1>
                <p class="text-sm text-blue-100">{{ __('messages.reset_password_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="p-6 sm:p-7 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="space-y-1.5">
                    <label for="reset-email" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.email') }}
                    </label>
                    <input
                        id="reset-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        value="{{ old('email', $email) }}"
                        @error('email') aria-invalid="true" aria-describedby="err-reset-email" @enderror
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('email')
                        <p id="err-reset-email" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="reset-password" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.new_password') }}
                    </label>
                    <input
                        id="reset-password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        required
                        placeholder="••••••••"
                        @error('password') aria-invalid="true" aria-describedby="err-reset-password" @enderror
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('password')
                        <p id="err-reset-password" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="reset-password-confirm" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.confirm_new_password') }}
                    </label>
                    <input
                        id="reset-password-confirm"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        required
                        placeholder="••••••••"
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md">
                    {{ __('messages.reset_password_button') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

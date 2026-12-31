@extends('layouts.app')
@section('title', __('messages.forgot_password_title'))

@section('content')
<div class="flex items-center justify-center py-4 sm:py-8">
    <div class="w-full max-w-md">
        <div class="bg-[var(--surface)] rounded-3xl shadow-xl border border-[var(--border)] overflow-hidden">
            <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-7 text-center text-white">
                <h1 class="text-2xl font-bold mb-1">{{ __('messages.forgot_password_title') }}</h1>
                <p class="text-sm text-blue-100">{{ __('messages.forgot_password_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('password.email') }}" class="p-6 sm:p-7 space-y-5">
                @csrf

                <div class="space-y-1.5">
                    <label for="forgot-email" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.email') }}
                    </label>
                    <input
                        id="forgot-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        @error('email') aria-invalid="true" aria-describedby="err-forgot-email" @enderror
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('email')
                        <p id="err-forgot-email" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md">
                    {{ __('messages.send_reset_link') }}
                </button>

                <a href="{{ route('login') }}" class="block w-full text-center bg-[var(--surface-muted)] text-[var(--text)] px-6 py-3 rounded-xl font-semibold text-sm hover:opacity-85 transition-opacity">
                    {{ __('messages.back_to_login') }}
                </a>
            </form>
        </div>
    </div>
</div>
@endsection

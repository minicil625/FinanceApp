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
                    <p class="text-sm text-blue-100">{{ __('messages.register_subtitle') }}</p>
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
                        @error('name') aria-invalid="true" aria-describedby="err-reg-name" @enderror
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('name')
                        <p id="err-reg-name" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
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
                        @error('email') aria-invalid="true" aria-describedby="err-reg-email" @enderror
                        class="app-input w-full px-4 py-3 rounded-xl text-sm"
                    >
                    @error('email')
                        <p id="err-reg-email" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <label for="reg-password" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.password') }}
                    </label>
                    <div class="relative">
                        <input
                            id="reg-password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            placeholder="••••••••"
                            @error('password') aria-invalid="true" aria-describedby="err-reg-password" @enderror
                            class="app-input w-full px-4 pr-11 py-3 rounded-xl text-sm"
                        >
                        <button type="button"
                                data-password-toggle="reg-password"
                                data-label-show="{{ __('messages.show_password') }}"
                                data-label-hide="{{ __('messages.hide_password') }}"
                                aria-label="{{ __('messages.show_password') }}"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-[var(--text-muted)] hover:text-[var(--text)]">
                            <svg data-eye-open class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg data-eye-closed class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p id="err-reg-password" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password Field -->
                <div class="space-y-1.5">
                    <label for="reg-password-confirm" class="block text-sm font-semibold text-[var(--text)]">
                        {{ __('messages.confirm_password') }}
                    </label>
                    <div class="relative">
                        <input
                            id="reg-password-confirm"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            placeholder="••••••••"
                            class="app-input w-full px-4 pr-11 py-3 rounded-xl text-sm"
                        >
                        <button type="button"
                                data-password-toggle="reg-password-confirm"
                                data-label-show="{{ __('messages.show_password') }}"
                                data-label-hide="{{ __('messages.hide_password') }}"
                                aria-label="{{ __('messages.show_password') }}"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 px-3 inline-flex items-center text-[var(--text-muted)] hover:text-[var(--text)]">
                            <svg data-eye-open class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg data-eye-closed class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                            </svg>
                        </button>
                    </div>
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
                            inputmode="numeric"
                            value="{{ old('income') }}"
                            placeholder="e.g., 5000000"
                            min="0"
                            step="1"
                            data-rp-target="reg-income-rp-hint"
                            @error('income') aria-invalid="true" aria-describedby="err-reg-income" @enderror
                            class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                        >
                    </div>
                    <p id="reg-income-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] hidden" aria-live="polite"></p>
                    <p class="text-xs text-[var(--text-muted)]">{{ __('messages.income_setup_later') }}</p>
                    @error('income')
                        <p id="err-reg-income" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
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
                        <span class="px-3 bg-[var(--surface)] text-[var(--text-muted)]">{{ __('messages.already_have_account') }}</span>
                    </div>
                </div>

                <!-- Login Link -->
                <a href="{{ route('login') }}"
                   class="block w-full text-center bg-[var(--surface-muted)] text-[var(--text)] px-6 py-3.5 rounded-xl font-semibold text-sm hover:opacity-85 transition-opacity">
                    {{ __('messages.login_link') }}
                </a>

            </form>
        </div>

        <!-- Legal Modals Trigger -->
        <div class="text-center mt-5">
            <p class="text-xs sm:text-sm text-[var(--text-muted)]">
                {{ __('messages.auth_agreement_prefix') }}
                <button type="button" onclick="document.getElementById('terms-dialog').showModal()" class="text-[var(--accent-blue)] hover:underline font-medium min-h-0">{{ __('messages.terms_of_service') }}</button>
                {{ __('messages.auth_and') }}
                <button type="button" onclick="document.getElementById('privacy-dialog').showModal()" class="text-[var(--accent-blue)] hover:underline font-medium min-h-0">{{ __('messages.privacy_policy') }}</button>
            </p>
        </div>
    </div>
</div>

<!-- Native Legal Info Dialogs -->
<dialog id="terms-dialog" closedby="any" aria-labelledby="terms-title" class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-md w-[calc(100%-2rem)]">
    <h1 id="terms-title" class="text-lg font-bold mb-2">{{ __('messages.terms_of_service') }}</h1>
    <p class="text-sm text-[var(--text-muted)] mb-5 leading-relaxed">{{ __('messages.terms_summary') }}</p>
    <form method="dialog" class="flex justify-end">
        <button value="close" autofocus class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">{{ __('messages.close') }}</button>
    </form>
</dialog>

<dialog id="privacy-dialog" closedby="any" aria-labelledby="privacy-title" class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-md w-[calc(100%-2rem)]">
    <h1 id="privacy-title" class="text-lg font-bold mb-2">{{ __('messages.privacy_policy') }}</h1>
    <p class="text-sm text-[var(--text-muted)] mb-5 leading-relaxed">{{ __('messages.privacy_summary') }}</p>
    <form method="dialog" class="flex justify-end">
        <button value="close" autofocus class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">{{ __('messages.close') }}</button>
    </form>
</dialog>
@endsection
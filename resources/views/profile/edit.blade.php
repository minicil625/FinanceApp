@extends('layouts.app')
@section('title', __('messages.edit_profile'))

@section('content')

<div class="max-w-4xl mx-auto">

    <!-- Header -->
    <div class="mb-6">
        <a href="{{ route('home') }}"
           class="inline-flex items-center gap-2 text-[var(--text-muted)] hover:text-[var(--text)] font-medium text-sm group mb-3">
            <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>{{ __('messages.back_to_home') }}</span>
        </a>

        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--text)]">
            {{ __('messages.edit_profile') }}
        </h1>
        <p class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.manage_account_info') }}</p>
    </div>

    <div class="grid md:grid-cols-3 gap-5">

        <!-- Sidebar -->
        <div class="md:col-span-1">
            <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 md:sticky md:top-24">
                <!-- User Avatar -->
                <div class="text-center mb-5">
                    <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
                        <span class="text-3xl font-bold text-white">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                    </div>
                    <h3 class="text-lg font-semibold text-[var(--text)]">{{ $user->name }}</h3>
                    <p class="text-xs text-[var(--text-muted)] break-all">{{ $user->email }}</p>
                    <div class="mt-2">
                        @if($user->hasVerifiedEmail())
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-[var(--success-text)]">
                                ✓ {{ __('messages.email_verified_badge') }}
                            </span>
                        @else
                            <a href="{{ route('verification.notice') }}"
                               class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/15 text-[var(--warning-text)] hover:underline">
                                {{ __('messages.email_unverified_notice') }}
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Financial Summary -->
                <div class="space-y-2.5 pt-4 border-t border-[var(--border)] mb-4 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.monthly_income') }}</span>
                        <span class="font-semibold text-[var(--text)]">Rp {{ number_format($user->income, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.savings_rate') }}</span>
                        <span class="font-semibold text-[var(--success-text)]">{{ $user->savings_percentage }}%</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.spendable') }}</span>
                        <span class="font-semibold text-[var(--accent-blue)]">Rp {{ number_format($user->getTotalBudget(), 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Category Split Summary -->
                <div class="space-y-2 pt-4 border-t border-[var(--border)] text-xs sm:text-sm">
                    @foreach($categories as $cat)
                        @php $style = $cat->style(); @endphp
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-2 text-[var(--text-muted)] min-w-0">
                                <span class="w-2 h-2 rounded-full {{ $style['dot'] }} shrink-0" aria-hidden="true"></span>
                                <span class="truncate">{{ $cat->displayName() }}</span>
                            </span>
                            <span class="font-semibold text-[var(--success-text)] shrink-0">{{ $cat->budget_percentage }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="md:col-span-2 space-y-5">

            <!-- Personal Information Card -->
            <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-blue-700 p-5 text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('messages.personal_information') }}</h2>
                            <p class="text-blue-100 text-xs">{{ __('messages.update_account_details') }}</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update.personal') }}" method="POST" class="p-5 sm:p-6 space-y-4">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="profile-name" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.name') }}
                        </label>
                        <input
                            id="profile-name"
                            type="text"
                            name="name"
                            autocomplete="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            @error('name') aria-invalid="true" aria-describedby="err-profile-name" @enderror
                            class="app-input w-full px-4 py-3 rounded-xl text-sm"
                        >
                        @error('name')
                            <p id="err-profile-name" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="profile-email" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.email') }}
                        </label>
                        <input
                            id="profile-email"
                            type="email"
                            name="email"
                            autocomplete="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            @error('email') aria-invalid="true" aria-describedby="err-profile-email" @enderror
                            class="app-input w-full px-4 py-3 rounded-xl text-sm"
                        >
                        @error('email')
                            <p id="err-profile-email" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md">
                            {{ __('messages.save_changes') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Financial Settings Card -->
            <div id="financial-settings" class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] overflow-hidden scroll-mt-24">
                <div class="bg-gradient-to-r from-green-600 to-green-700 p-5 text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('messages.financial_settings') }}</h2>
                            <p class="text-green-100 text-xs">{{ __('messages.configure_budget_savings') }}</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update.financial') }}" method="POST" class="p-5 sm:p-6 space-y-4" id="financial-form">
                    @csrf

                    <div class="space-y-1.5">
                        <label for="income-input" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.monthly_income') }}
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span class="text-[var(--text-muted)] text-sm font-semibold">Rp</span>
                            </div>
                            <input
                                type="number"
                                name="income"
                                id="income-input"
                                inputmode="numeric"
                                value="{{ old('income', $user->income) }}"
                                required
                                min="0"
                                placeholder="0"
                                data-rp-target="income-rp-hint"
                                @error('income') aria-invalid="true" aria-describedby="err-income" @enderror
                                class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                            >
                        </div>
                        <p id="income-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] hidden" aria-live="polite"></p>
                        @error('income')
                            <p id="err-income" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="savings-input" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.savings_percentage') }}
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="savings_percentage"
                                id="savings-input"
                                inputmode="numeric"
                                value="{{ old('savings_percentage', $user->savings_percentage) }}"
                                required
                                min="0"
                                max="100"
                                @error('savings_percentage') aria-invalid="true" aria-describedby="err-savings" @enderror
                                class="app-input w-full px-4 pr-10 py-3 rounded-xl text-sm"
                            >
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <span class="text-[var(--text-muted)] text-sm font-semibold">%</span>
                            </div>
                        </div>
                        @error('savings_percentage')
                            <p id="err-savings" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-xl p-4">
                        <h4 class="font-semibold text-[var(--text)] mb-2 text-sm">{{ __('messages.budget_preview') }}</h4>
                        <div class="space-y-1.5 text-sm">
                            <div class="flex justify-between">
                                <span class="text-[var(--text-muted)]">{{ __('messages.monthly_income') }}:</span>
                                <span class="font-semibold text-[var(--text)]" id="preview-income">Rp {{ number_format($user->income, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[var(--text-muted)]">{{ __('messages.savings') }} (<span id="preview-savings-percent">{{ $user->savings_percentage }}</span>%):</span>
                                <span class="font-semibold text-[var(--success-text)]" id="preview-savings">Rp {{ number_format($user->income * $user->savings_percentage / 100, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-emerald-500/25">
                                <span class="text-[var(--text)] font-semibold">{{ __('messages.spendable_budget') }}:</span>
                                <span class="font-bold text-[var(--accent-blue)]" id="preview-budget">Rp {{ number_format($user->getTotalBudget(), 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full bg-gradient-to-r from-green-600 to-green-700 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:from-green-700 hover:to-green-800 transition-colors shadow-md">
                            {{ __('messages.update_financial_settings') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Budget Category Distribution Card -->
            <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] overflow-hidden">
                <div class="bg-gradient-to-r from-orange-600 to-orange-700 p-5 text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('messages.category_budgets') }}</h2>
                            <p class="text-orange-100 text-xs">{{ __('messages.category_allocation_subtitle') }}</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update.categories') }}" method="POST" class="p-5 sm:p-6 space-y-5" id="category-form">
                    @csrf

                    @error('budget_total')
                        <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-3.5" role="alert">
                            <p class="text-sm text-[var(--danger-text)] font-medium">{{ $message }}</p>
                        </div>
                    @enderror

                    <div id="category-total-error" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-3.5" role="alert">
                        <p class="text-sm text-[var(--danger-text)] font-medium">{{ __('messages.category_total_error') }}</p>
                    </div>

                    <div class="bg-orange-500/10 border border-orange-500/25 rounded-xl p-3.5 flex items-center justify-between text-sm">
                        <span class="text-[var(--text-muted)]">{{ __('messages.current_total') }}</span>
                        <span class="font-bold text-[var(--success-text)]" id="total-percentage">100%</span>
                    </div>

                    <div class="space-y-5">
                        @foreach($categories as $cat)
                            @php
                                $style = $cat->style();
                                $val = old('budgets.' . $cat->id, $cat->budget_percentage);
                            @endphp
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="cat-{{ $cat->id }}" class="flex items-center gap-2.5 text-sm font-semibold text-[var(--text)] min-w-0">
                                        <span class="w-8 h-8 {{ $style['bg'] }} rounded-lg flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 {{ $style['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $style['icon'] }}"></path>
                                            </svg>
                                        </span>
                                        <span class="truncate">{{ $cat->displayName() }}</span>
                                    </label>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <input
                                            type="number"
                                            name="budgets[{{ $cat->id }}]"
                                            id="cat-{{ $cat->id }}"
                                            data-cat-input="{{ $cat->id }}"
                                            inputmode="numeric"
                                            value="{{ $val }}"
                                            min="0"
                                            max="100"
                                            class="app-input w-16 px-2 py-1 text-center rounded-lg text-sm font-semibold"
                                        >
                                        <span class="text-xs font-medium text-[var(--text-muted)]">%</span>
                                        @if($categories->count() > 1)
                                            <button
                                                type="button"
                                                data-delete-category-url="{{ route('profile.categories.destroy', $cat->id) }}"
                                                data-delete-category-name="{{ $cat->displayName() }}"
                                                aria-label="{{ __('messages.delete') }} {{ $cat->displayName() }}"
                                                class="ml-1 p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--danger-text)] hover:bg-red-500/10 transition-colors"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                <input
                                    type="range"
                                    id="slider-{{ $cat->id }}"
                                    data-cat-slider="{{ $cat->id }}"
                                    aria-label="{{ $cat->displayName() }}"
                                    min="0"
                                    max="100"
                                    value="{{ $val }}"
                                    class="w-full h-2 bg-[var(--surface-muted)] rounded-lg cursor-pointer {{ $style['accent'] }}"
                                >
                                <p class="text-xs text-[var(--text-muted)]" id="amount-{{ $cat->id }}">
                                    Rp {{ number_format($user->getTotalBudget() * ($val / 100), 0, ',', '.') }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full bg-gradient-to-r from-orange-600 to-orange-700 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:from-orange-700 hover:to-orange-800 transition-colors shadow-md">
                            {{ __('messages.save_changes') }}
                        </button>
                    </div>
                </form>

                <!-- Add Custom Category Section -->
                <div class="border-t border-[var(--border)] p-5 sm:p-6 bg-[var(--surface-muted)]/40">
                    <h3 class="text-sm font-semibold text-[var(--text)] mb-3">{{ __('messages.add_category') }}</h3>
                    <form action="{{ route('profile.categories.store') }}" method="POST" class="space-y-4">
                        @csrf

                        <div class="space-y-1.5">
                            <label for="new-category-name" class="block text-xs font-semibold text-[var(--text-muted)]">
                                {{ __('messages.category_name') }}
                            </label>
                            <input
                                id="new-category-name"
                                type="text"
                                name="category_name"
                                value="{{ old('category_name') }}"
                                required
                                maxlength="60"
                                placeholder="{{ __('messages.category_name_placeholder') }}"
                                @error('category_name') aria-invalid="true" aria-describedby="err-category-name" @enderror
                                class="app-input w-full px-3.5 py-2.5 rounded-xl text-sm"
                            >
                            @error('category_name')
                                <p id="err-category-name" class="text-[var(--danger-text)] text-xs">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <!-- Color Picker -->
                            <fieldset class="space-y-1.5">
                                <legend class="block text-xs font-semibold text-[var(--text-muted)]">
                                    {{ __('messages.category_color') }}
                                </legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach(\App\Models\Category::COLOR_STYLES as $colorKey => $colorMeta)
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="category_color"
                                                value="{{ $colorKey }}"
                                                class="sr-only peer"
                                                {{ old('category_color', 'blue') === $colorKey ? 'checked' : '' }}
                                            >
                                            <span
                                                class="w-7 h-7 rounded-full {{ $colorMeta['dot'] }} flex items-center justify-center ring-2 ring-transparent peer-checked:ring-[var(--text)] peer-checked:ring-offset-2 peer-checked:ring-offset-[var(--surface)] transition-all"
                                                title="{{ ucfirst($colorKey) }}"
                                            >
                                                <span class="sr-only">{{ ucfirst($colorKey) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('category_color')
                                    <p class="text-[var(--danger-text)] text-xs">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <!-- Icon Picker -->
                            <fieldset class="space-y-1.5">
                                <legend class="block text-xs font-semibold text-[var(--text-muted)]">
                                    {{ __('messages.category_icon') }}
                                </legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach(\App\Models\Category::ICON_PATHS as $iconKey => $iconPath)
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="category_icon"
                                                value="{{ $iconKey }}"
                                                class="sr-only peer"
                                                {{ old('category_icon', 'tag') === $iconKey ? 'checked' : '' }}
                                            >
                                            <span
                                                class="w-8 h-8 rounded-lg border border-[var(--border)] bg-[var(--surface)] text-[var(--text-muted)] peer-checked:border-blue-500 peer-checked:bg-blue-500/15 peer-checked:text-[var(--accent-blue)] flex items-center justify-center transition-colors"
                                                title="{{ ucfirst($iconKey) }}"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"></path>
                                                </svg>
                                                <span class="sr-only">{{ ucfirst($iconKey) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('category_icon')
                                    <p class="text-[var(--danger-text)] text-xs">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        </div>

                        <button
                            type="submit"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[var(--surface)] border border-[var(--border)] hover:border-orange-500/60 text-sm font-semibold text-[var(--text)] hover:text-orange-500 transition-colors inline-flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span>{{ __('messages.add_category') }}</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Card -->
            <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] overflow-hidden">
                <div class="bg-gradient-to-r from-purple-600 to-purple-700 p-5 text-white">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('messages.change_password') }}</h2>
                            <p class="text-purple-100 text-xs">{{ __('messages.update_account_security') }}</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update.password') }}" method="POST" class="p-5 sm:p-6 space-y-4">
                    @csrf

                    @foreach([
                        ['id' => 'current_password', 'label' => 'current_password', 'auto' => 'current-password', 'err' => 'current_password'],
                        ['id' => 'new_password', 'label' => 'new_password', 'auto' => 'new-password', 'err' => 'new_password'],
                        ['id' => 'new_password_confirmation', 'label' => 'confirm_new_password', 'auto' => 'new-password', 'err' => null],
                    ] as $pw)
                        <div class="space-y-1.5">
                            <label for="{{ $pw['id'] }}" class="block text-sm font-semibold text-[var(--text)]">
                                {{ __('messages.' . $pw['label']) }}
                            </label>
                            <div class="relative">
                                <input
                                    id="{{ $pw['id'] }}"
                                    type="password"
                                    name="{{ $pw['id'] }}"
                                    autocomplete="{{ $pw['auto'] }}"
                                    placeholder="••••••••"
                                    @if($pw['err']) @error($pw['err']) aria-invalid="true" aria-describedby="err-{{ $pw['err'] }}" @enderror @endif
                                    class="app-input w-full px-4 pr-11 py-3 rounded-xl text-sm"
                                >
                                <button type="button"
                                        data-password-toggle="{{ $pw['id'] }}"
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
                            @if($pw['err'])
                                @error($pw['err'])
                                    <p id="err-{{ $pw['err'] }}" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    @endforeach

                    <div class="bg-amber-500/10 border border-amber-500/25 rounded-xl p-4 text-xs sm:text-sm text-[var(--text-muted)]">
                        <p class="font-semibold text-[var(--text)] mb-1">{{ __('messages.password_requirements') }}:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            <li>{{ __('messages.password_min_length') }}</li>
                            <li>{{ __('messages.password_must_match') }}</li>
                        </ul>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full bg-gradient-to-r from-purple-600 to-purple-700 text-white px-6 py-3 rounded-xl font-semibold text-sm hover:from-purple-700 hover:to-purple-800 transition-colors shadow-md">
                            {{ __('messages.update_password') }}
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

</div>

<!-- Native Delete Category Dialog -->
<dialog id="delete-category-dialog" closedby="any" aria-labelledby="delete-category-title" class="p-0 bg-transparent max-w-sm w-[calc(100%-2rem)] m-auto">
    <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 shadow-2xl">
        <div class="flex items-start gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl bg-red-500/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-[var(--danger-text)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
            </div>
            <div class="min-w-0">
                <h3 id="delete-category-title" class="text-base font-bold text-[var(--text)]">{{ __('messages.delete') }}</h3>
                <p id="delete-category-subtitle" class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.confirm_delete_category') }}</p>
            </div>
        </div>
        <form id="delete-category-form" method="POST" action="" class="flex items-center justify-end gap-2">
            @csrf
            <button type="button" id="cancel-delete-category" class="px-4 py-2 rounded-xl border border-[var(--border)] text-sm font-semibold text-[var(--text)] hover:bg-[var(--surface-muted)] transition-colors">
                {{ __('messages.cancel') }}
            </button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition-colors">
                {{ __('messages.delete') }}
            </button>
        </form>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const incomeInput = document.getElementById('income-input');
    const savingsInput = document.getElementById('savings-input');
    const catInputs = Array.from(document.querySelectorAll('[data-cat-input]'));
    const totalErrorText = @json(__('messages.category_total_error'));
    const confirmDeleteCategoryBase = @json(__('messages.confirm_delete_category'));
    let liveTotalBudget = {{ $user->getTotalBudget() }};

    function updateCategoryAmount(catId, percentage) {
        const amount = liveTotalBudget * ((parseInt(percentage, 10) || 0) / 100);
        const amountDisplay = document.getElementById('amount-' + catId);
        if (amountDisplay) {
            amountDisplay.textContent = 'Rp ' + Math.round(amount).toLocaleString('id-ID');
        }
    }

    function refreshAllCategoryAmounts() {
        catInputs.forEach(function(input) {
            updateCategoryAmount(input.dataset.catInput, input.value);
        });
    }

    if (incomeInput && savingsInput) {
        function updateFinancialPreview() {
            const income = parseInt(incomeInput.value, 10) || 0;
            const savingsPercent = Math.min(100, Math.max(0, parseInt(savingsInput.value, 10) || 0));
            const savings = income * savingsPercent / 100;
            liveTotalBudget = income - savings;

            document.getElementById('preview-income').textContent = 'Rp ' + income.toLocaleString('id-ID');
            document.getElementById('preview-savings-percent').textContent = savingsPercent;
            document.getElementById('preview-savings').textContent = 'Rp ' + Math.round(savings).toLocaleString('id-ID');
            document.getElementById('preview-budget').textContent = 'Rp ' + Math.round(liveTotalBudget).toLocaleString('id-ID');
            refreshAllCategoryAmounts();
        }

        incomeInput.addEventListener('input', updateFinancialPreview);
        savingsInput.addEventListener('input', updateFinancialPreview);
    }

    function updateTotal() {
        let total = 0;
        catInputs.forEach(function(input) {
            total += parseInt(input.value, 10) || 0;
        });

        const totalDisplay = document.getElementById('total-percentage');
        const totalError = document.getElementById('category-total-error');
        if (totalDisplay) {
            totalDisplay.textContent = total + '%';
            totalDisplay.classList.remove('text-[var(--danger-text)]', 'text-[var(--warning-text)]', 'text-[var(--success-text)]');
            if (total === 100) {
                totalDisplay.classList.add('text-[var(--success-text)]');
                if (totalError) totalError.classList.add('hidden');
            } else if (total > 90 && total < 110) {
                totalDisplay.classList.add('text-[var(--warning-text)]');
            } else {
                totalDisplay.classList.add('text-[var(--danger-text)]');
            }
        }
        return total;
    }

    catInputs.forEach(function(input) {
        const catId = input.dataset.catInput;
        const slider = document.getElementById('slider-' + catId);
        if (slider) {
            input.addEventListener('input', function() {
                slider.value = this.value;
                updateCategoryAmount(catId, this.value);
                updateTotal();
            });
            slider.addEventListener('input', function() {
                input.value = this.value;
                updateCategoryAmount(catId, this.value);
                updateTotal();
            });
        }
    });

    const categoryForm = document.getElementById('category-form');
    if (categoryForm) {
        categoryForm.addEventListener('submit', function(e) {
            if (updateTotal() !== 100) {
                e.preventDefault();
                const totalError = document.getElementById('category-total-error');
                if (totalError) totalError.classList.remove('hidden');
                if (typeof showInlineToast === 'function') {
                    showInlineToast(totalErrorText, 'error');
                }
            }
        });
    }

    // Native delete-category modal wiring
    const deleteDialog = document.getElementById('delete-category-dialog');
    const deleteForm = document.getElementById('delete-category-form');
    const deleteTitle = document.getElementById('delete-category-title');
    const deleteSubtitle = document.getElementById('delete-category-subtitle');
    const cancelDeleteBtn = document.getElementById('cancel-delete-category');

    if (deleteDialog && deleteForm) {
        document.querySelectorAll('[data-delete-category-url]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const url = this.dataset.deleteCategoryUrl;
                const name = this.dataset.deleteCategoryName || '';
                deleteForm.action = url;
                if (deleteTitle) deleteTitle.textContent = name;
                if (deleteSubtitle) deleteSubtitle.textContent = confirmDeleteCategoryBase;
                deleteDialog.showModal();
            });
        });

        if (cancelDeleteBtn) {
            cancelDeleteBtn.addEventListener('click', function() {
                deleteDialog.close();
            });
        }

        deleteDialog.addEventListener('click', function(e) {
            if (e.target === deleteDialog) {
                deleteDialog.close();
            }
        });
    }

    updateTotal();
});
</script>

@endsection
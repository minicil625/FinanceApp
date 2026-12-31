@extends('layouts.app')
@section('title', __('messages.edit_profile'))

@section('content')

@php
    $categories = [
        [
            'name' => 'transportation',
            'default' => 20,
            'bg' => 'bg-purple-500/15',
            'text' => 'text-purple-500',
            'accent' => 'accent-purple-600',
            'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        ],
        [
            'name' => 'food',
            'default' => 35,
            'bg' => 'bg-green-500/15',
            'text' => 'text-green-500',
            'accent' => 'accent-green-600',
            'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        ],
        [
            'name' => 'home_utilities',
            'default' => 30,
            'bg' => 'bg-orange-500/15',
            'text' => 'text-orange-500',
            'accent' => 'accent-orange-600',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        ],
        [
            'name' => 'entertainment',
            'default' => 15,
            'bg' => 'bg-pink-500/15',
            'text' => 'text-pink-500',
            'accent' => 'accent-pink-600',
            'icon' => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
    ];
@endphp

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
                </div>

                <!-- Financial Summary -->
                <div class="space-y-2.5 pt-4 border-t border-[var(--border)] mb-4 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.monthly_income') }}</span>
                        <span class="font-semibold text-[var(--text)]">Rp {{ number_format($user->income, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.savings_rate') }}</span>
                        <span class="font-semibold text-emerald-500">{{ $user->savings_percentage }}%</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">{{ __('messages.spendable') }}</span>
                        <span class="font-semibold text-blue-500">Rp {{ number_format($user->getTotalBudget(), 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Category Split Summary -->
                <div class="space-y-2 pt-4 border-t border-[var(--border)] text-xs sm:text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[var(--text-muted)]">{{ __('messages.category_transportation') }}</span>
                        <span class="font-semibold text-emerald-500">{{ $user->budget_transportation }}%</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[var(--text-muted)]">{{ __('messages.category_food') }}</span>
                        <span class="font-semibold text-emerald-500">{{ $user->budget_food }}%</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[var(--text-muted)]">{{ __('messages.category_home_utilities') }}</span>
                        <span class="font-semibold text-emerald-500">{{ $user->budget_home_utilities }}%</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[var(--text-muted)]">{{ __('messages.category_entertainment') }}</span>
                        <span class="font-semibold text-emerald-500">{{ $user->budget_entertainment }}%</span>
                    </div>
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
                            class="app-input w-full px-4 py-3 rounded-xl text-sm"
                        >
                        @error('name')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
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
                            class="app-input w-full px-4 py-3 rounded-xl text-sm"
                        >
                        @error('email')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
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
            <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] overflow-hidden">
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
                            <input type="number" name="income" id="income-input" value="{{ old('income', $user->income) }}" required min="0" placeholder="0" class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm">
                        </div>
                        @error('income')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="savings-input" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.savings_percentage') }}
                        </label>
                        <div class="relative">
                            <input type="number" name="savings_percentage" id="savings-input" value="{{ old('savings_percentage', $user->savings_percentage) }}" required min="0" max="100" class="app-input w-full px-4 pr-10 py-3 rounded-xl text-sm">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                <span class="text-[var(--text-muted)] text-sm font-semibold">%</span>
                            </div>
                        </div>
                        @error('savings_percentage')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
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
                                <span class="font-semibold text-emerald-500" id="preview-savings">Rp {{ number_format($user->income * $user->savings_percentage / 100, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-emerald-500/25">
                                <span class="text-[var(--text)] font-semibold">{{ __('messages.spendable_budget') }}:</span>
                                <span class="font-bold text-blue-500" id="preview-budget">Rp {{ number_format($user->getTotalBudget(), 0, ',', '.') }}</span>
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
                            <p class="text-orange-100 text-xs">Customize your spending allocation (total must equal 100%)</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('profile.update.categories') }}" method="POST" class="p-5 sm:p-6 space-y-5" id="category-form">
                    @csrf

                    @error('budget_total')
                        <div class="bg-red-500/10 border border-red-500/30 rounded-xl p-3.5">
                            <p class="text-sm text-red-500 font-medium">{{ $message }}</p>
                        </div>
                    @enderror

                    <div id="category-total-error" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-3.5">
                        <p class="text-sm text-red-500 font-medium">Category budget percentages must total exactly 100%.</p>
                    </div>

                    <div class="bg-orange-500/10 border border-orange-500/25 rounded-xl p-3.5 flex items-center justify-between text-sm">
                        <span class="text-[var(--text-muted)]">Current Total:</span>
                        <span class="font-bold text-emerald-500" id="total-percentage">100%</span>
                    </div>

                    <div class="space-y-5">
                        @foreach($categories as $cat)
                            @php
                                $val = old('budget_' . $cat['name'], $user->{'budget_' . $cat['name']} ?? $cat['default']);
                            @endphp
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="cat-{{ $cat['name'] }}" class="flex items-center gap-2.5 text-sm font-semibold text-[var(--text)]">
                                        <span class="w-8 h-8 {{ $cat['bg'] }} rounded-lg flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 {{ $cat['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cat['icon'] }}"></path>
                                            </svg>
                                        </span>
                                        <span>{{ __('messages.category_' . $cat['name']) }}</span>
                                    </label>
                                    <div class="flex items-center gap-1.5">
                                        <input
                                            type="number"
                                            name="budget_{{ $cat['name'] }}"
                                            id="cat-{{ $cat['name'] }}"
                                            value="{{ $val }}"
                                            min="0"
                                            max="100"
                                            class="app-input w-16 px-2 py-1 text-center rounded-lg text-sm font-semibold"
                                        >
                                        <span class="text-xs font-medium text-[var(--text-muted)]">%</span>
                                    </div>
                                </div>
                                <input
                                    type="range"
                                    id="slider-{{ $cat['name'] }}"
                                    aria-label="{{ __('messages.category_' . $cat['name']) }}"
                                    min="0"
                                    max="100"
                                    value="{{ $val }}"
                                    class="w-full h-2 bg-[var(--surface-muted)] rounded-lg cursor-pointer {{ $cat['accent'] }}"
                                >
                                <p class="text-xs text-[var(--text-muted)]" id="amount-{{ $cat['name'] }}">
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

                    <div class="space-y-1.5">
                        <label for="current_password" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.current_password') }}
                        </label>
                        <input id="current_password" type="password" name="current_password" autocomplete="current-password" placeholder="••••••••" class="app-input w-full px-4 py-3 rounded-xl text-sm">
                        @error('current_password')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="new_password" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.new_password') }}
                        </label>
                        <input id="new_password" type="password" name="new_password" autocomplete="new-password" placeholder="••••••••" class="app-input w-full px-4 py-3 rounded-xl text-sm">
                        @error('new_password')
                            <p class="text-red-500 text-sm">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="new_password_confirmation" class="block text-sm font-semibold text-[var(--text)]">
                            {{ __('messages.confirm_new_password') }}
                        </label>
                        <input id="new_password_confirmation" type="password" name="new_password_confirmation" autocomplete="new-password" placeholder="••••••••" class="app-input w-full px-4 py-3 rounded-xl text-sm">
                    </div>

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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const incomeInput = document.getElementById('income-input');
    const savingsInput = document.getElementById('savings-input');

    if (incomeInput && savingsInput) {
        function updateFinancialPreview() {
            const income = parseInt(incomeInput.value, 10) || 0;
            const savingsPercent = Math.min(100, Math.max(0, parseInt(savingsInput.value, 10) || 0));
            const savings = income * savingsPercent / 100;
            const budget = income - savings;

            document.getElementById('preview-income').textContent = 'Rp ' + income.toLocaleString('id-ID');
            document.getElementById('preview-savings-percent').textContent = savingsPercent;
            document.getElementById('preview-savings').textContent = 'Rp ' + Math.round(savings).toLocaleString('id-ID');
            document.getElementById('preview-budget').textContent = 'Rp ' + Math.round(budget).toLocaleString('id-ID');
        }

        incomeInput.addEventListener('input', updateFinancialPreview);
        savingsInput.addEventListener('input', updateFinancialPreview);
    }

    const categories = ['transportation', 'food', 'home_utilities', 'entertainment'];
    const totalBudget = {{ $user->getTotalBudget() }};

    function updateCategoryAmount(category, percentage) {
        const amount = totalBudget * ((parseInt(percentage, 10) || 0) / 100);
        const amountDisplay = document.getElementById('amount-' + category);
        if (amountDisplay) {
            amountDisplay.textContent = 'Rp ' + Math.round(amount).toLocaleString('id-ID');
        }
    }

    function updateTotal() {
        let total = 0;
        categories.forEach(function(category) {
            const input = document.getElementById('cat-' + category);
            if (input) {
                total += parseInt(input.value, 10) || 0;
            }
        });

        const totalDisplay = document.getElementById('total-percentage');
        const totalError = document.getElementById('category-total-error');
        if (totalDisplay) {
            totalDisplay.textContent = total + '%';
            totalDisplay.classList.remove('text-red-500', 'text-amber-500', 'text-emerald-500');
            if (total === 100) {
                totalDisplay.classList.add('text-emerald-500');
                if (totalError) totalError.classList.add('hidden');
            } else if (total > 90 && total < 110) {
                totalDisplay.classList.add('text-amber-500');
            } else {
                totalDisplay.classList.add('text-red-500');
            }
        }
        return total;
    }

    categories.forEach(function(category) {
        const input = document.getElementById('cat-' + category);
        const slider = document.getElementById('slider-' + category);
        if (input && slider) {
            input.addEventListener('input', function() {
                slider.value = this.value;
                updateCategoryAmount(category, this.value);
                updateTotal();
            });
            slider.addEventListener('input', function() {
                input.value = this.value;
                updateCategoryAmount(category, this.value);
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
                    showInlineToast('Category budget percentages must total exactly 100%.', 'error');
                }
            }
        });
    }

    updateTotal();
});
</script>

@endsection
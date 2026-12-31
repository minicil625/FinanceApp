@extends('layouts.app')
@section('title', __('messages.dashboard'))

@section('content')

@php
    $rawRatio = $totalBudget > 0 ? ($totalSpent / $totalBudget) : 0;
    $spentRatio = min($rawRatio, 1);
    $spentPercent = $totalBudget > 0 ? min(round($rawRatio * 100), 100) : 0;
    $ringRadius = 82;
    $ringCircumference = 2 * 3.14159265 * $ringRadius;
    $ringOffset = $ringCircumference * (1 - $spentRatio);
@endphp

<div class="space-y-4 sm:space-y-6">

    <!-- Welcome Header -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl shadow-lg p-5 sm:p-7 text-white">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-3xl font-bold mb-1">
                    {{ __('messages.welcome', ['name' => auth()->user()->name]) }}
                </h1>
                <p class="text-sm sm:text-base text-blue-100">{{ __('messages.dashboard_subtitle') }}</p>
            </div>
            <div class="hidden sm:flex w-14 h-14 bg-white/20 backdrop-blur-sm rounded-full items-center justify-center shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Zero-Income Onboarding Banner OR Smart Budget Tip -->
    @if($user->income <= 0)
        <div id="onboarding-income-banner" class="bg-blue-500/10 border border-blue-500/30 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center shrink-0 text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-[var(--text)]">{{ __('messages.onboarding_income_title') }}</h2>
                    <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-0.5">{{ __('messages.onboarding_income_desc') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('profile.edit') }}#financial-settings"
                   class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-colors">
                    {{ __('messages.onboarding_income_cta') }}
                </a>
                <button type="button"
                        id="dismiss-onboarding-banner"
                        aria-label="{{ __('messages.dismiss') }}"
                        class="p-2 rounded-xl text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-muted)] transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
        <script>
            (function() {
                const banner = document.getElementById('onboarding-income-banner');
                const btn = document.getElementById('dismiss-onboarding-banner');
                try {
                    if (banner && sessionStorage.getItem('fillup_hide_income_banner') === '1') {
                        banner.classList.add('hidden');
                    }
                    if (btn && banner) {
                        btn.addEventListener('click', function() {
                            banner.classList.add('hidden');
                            sessionStorage.setItem('fillup_hide_income_banner', '1');
                        });
                    }
                } catch (e) {
                    if (btn && banner) btn.addEventListener('click', function() { banner.classList.add('hidden'); });
                }
            })();
        </script>
    @elseif($totalBudget > 0)
        @php
            if ($totalSpent > $totalBudget) {
                $tipBox = 'bg-red-500/10 border-red-500/30';
                $tipTitle = 'text-[var(--danger-text)]';
                $tipText = __('messages.budget_tip_overspent');
                $tipIcon = '⚠️';
            } elseif ($rawRatio >= 0.8) {
                $tipBox = 'bg-amber-500/10 border-amber-500/30';
                $tipTitle = 'text-[var(--warning-text)]';
                $tipText = __('messages.budget_tip_almost_limit');
                $tipIcon = '⚡';
            } else {
                $tipBox = 'bg-emerald-500/10 border-emerald-500/30';
                $tipTitle = 'text-[var(--success-text)]';
                $tipText = __('messages.budget_tip_good');
                $tipIcon = '✅';
            }
        @endphp
        <div class="rounded-2xl border p-4 flex items-start gap-3 {{ $tipBox }}">
            <span class="text-base leading-6 shrink-0" aria-hidden="true">{{ $tipIcon }}</span>
            <div class="text-xs sm:text-sm">
                <span class="font-semibold {{ $tipTitle }}">{{ __('messages.budget_tip') }}:</span>
                <span class="text-[var(--text)]">{{ $tipText }}</span>
            </div>
        </div>
    @endif

    <!-- Top Row: Monthly Overview & Recent Expenses -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Monthly Overview Card -->
        <div class="lg:col-span-2 bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
            <h2 class="text-lg sm:text-xl font-bold text-[var(--text)] mb-5">{{ __('messages.monthly_overview') }}</h2>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">

                <!-- Accurate Percentage Progress Ring -->
                <div class="flex justify-center flex-1">
                    <div class="relative inline-flex items-center justify-center w-48 h-48 sm:w-52 sm:h-52">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 200 200" aria-label="{{ $spentPercent }}% {{ __('messages.spent') }}">
                            <circle cx="100" cy="100" r="{{ $ringRadius }}" stroke="currentColor" stroke-width="14" fill="transparent" class="text-[var(--border)]" />
                            <circle cx="100" cy="100" r="{{ $ringRadius }}" stroke="currentColor" stroke-width="14" fill="transparent"
                                    stroke-dasharray="{{ number_format($ringCircumference, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format($ringOffset, 2, '.', '') }}"
                                    class="{{ $totalSpent > $totalBudget ? 'text-[var(--danger-text)]' : 'text-[var(--accent-blue)]' }}"
                                    stroke-linecap="round" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-4xl font-bold text-[var(--text)]">{{ $spentPercent }}%</span>
                            <span class="text-sm text-[var(--text-muted)]">{{ __('messages.spent') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Financial Metrics -->
                <div class="flex-1 space-y-3">
                    <div class="bg-blue-500/10 rounded-xl p-4 border border-blue-500/25">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h3 class="text-sm font-semibold text-[var(--accent-blue)]">{{ __('messages.total_spent') }}</h3>
                            @if($momDeltaPercent !== null)
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $momDeltaPercent > 0 ? 'bg-red-500/15 text-[var(--danger-text)]' : 'bg-emerald-500/15 text-[var(--success-text)]' }}">
                                    {{ $momDeltaPercent > 0 ? '+' : '' }}{{ $momDeltaPercent }}% {{ __('messages.vs_last_month') }}
                                </span>
                            @else
                                <span class="text-xs text-[var(--text-muted)]">{{ __('messages.monthly') }}</span>
                            @endif
                        </div>
                        <p class="text-2xl font-bold text-[var(--text)]">Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
                    </div>

                    <div class="bg-emerald-500/10 rounded-xl p-4 border border-emerald-500/25">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-sm font-semibold text-[var(--success-text)]">{{ __('messages.remaining') }}</h3>
                            @if($remainingBudget < 0)
                                <span class="text-xs font-semibold text-[var(--danger-text)]">{{ __('messages.over_budget') }}</span>
                            @endif
                        </div>
                        <p class="text-2xl font-bold {{ $remainingBudget >= 0 ? 'text-[var(--success-text)]' : 'text-[var(--danger-text)]' }}">
                            Rp {{ number_format(abs($remainingBudget), 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="bg-purple-500/10 rounded-xl p-4 border border-purple-500/25">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-sm font-semibold text-[var(--accent-purple)]">{{ __('messages.savings') }}</h3>
                            <span class="text-xs font-semibold text-[var(--accent-purple)]">{{ $user->savings_percentage }}%</span>
                        </div>
                        <p class="text-2xl font-bold text-[var(--accent-purple)]">Rp {{ number_format($savings, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            <!-- Dynamic Category Breakdown -->
            <div class="mt-6 pt-6 border-t border-[var(--border)]">
                <h3 class="font-semibold text-[var(--text)] text-base sm:text-lg mb-4">{{ __('messages.category_breakdown') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($categorySpending as $catData)
                        @php
                            $cat = $catData['category'];
                            $percentage = $catData['percentage'];
                            $isOverBudget = $catData['spent'] > $catData['budget'] && $catData['budget'] > 0;
                            $style = $cat->style();
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-3 h-3 rounded-full shrink-0 {{ $style['dot'] }}"></span>
                                    <span class="font-medium text-[var(--text)] truncate">{{ $cat->displayName() }}</span>
                                </div>
                                <span class="font-semibold shrink-0 {{ $isOverBudget ? 'text-[var(--danger-text)]' : 'text-[var(--text-muted)]' }}">
                                    {{ number_format($percentage, 0) }}%
                                </span>
                            </div>
                            <div class="w-full bg-[var(--surface-muted)] rounded-full h-2.5 overflow-hidden">
                                <div class="h-2.5 rounded-full transition-all duration-300 {{ $isOverBudget ? 'bg-red-500' : $style['dot'] }}"
                                     style="width: {{ min($percentage, 100) }}%"></div>
                            </div>
                            <div class="flex justify-between text-xs text-[var(--text-muted)]">
                                <span class="font-medium text-[var(--text)]">Rp {{ number_format($catData['spent'], 0, ',', '.') }}</span>
                                <span>/ Rp {{ number_format($catData['budget'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Quick Actions (Desktop) & Recent Expenses Card -->
        <div class="lg:col-span-1 bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="hidden md:block mb-6 pb-5 border-b border-[var(--border)]">
                    <h2 class="text-base sm:text-lg font-bold text-[var(--text)] mb-3">{{ __('messages.quick_actions') }}</h2>

                    <div class="space-y-2.5">
                        <a href="{{ route('expenses.create') }}"
                           class="flex items-center gap-3 p-3 bg-blue-500/10 hover:bg-blue-500/20 rounded-xl transition-colors group">
                            <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-[var(--text)] text-sm">{{ __('messages.add_expense') }}</h3>
                                <p class="text-xs text-[var(--text-muted)] truncate">{{ __('messages.add_expense_desc') }}</p>
                            </div>
                        </a>

                        <a href="{{ route('expenses.index') }}"
                           class="flex items-center gap-3 p-3 bg-[var(--surface-muted)] hover:opacity-90 rounded-xl transition-opacity group">
                            <div class="w-10 h-10 bg-slate-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-[var(--text)] text-sm">{{ __('messages.view_all_expenses') }}</h3>
                                <p class="text-xs text-[var(--text-muted)] truncate">{{ __('messages.view_all_expenses_desc') }}</p>
                            </div>
                        </a>

                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-3 p-3 bg-purple-500/10 hover:bg-purple-500/20 rounded-xl transition-colors group">
                            <div class="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-[var(--text)] text-sm">{{ __('messages.edit_profile') }}</h3>
                                <p class="text-xs text-[var(--text-muted)] truncate">{{ __('messages.edit_profile_desc') }}</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Recent Expenses -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-[var(--text)]">{{ __('messages.recent_expenses') }}</h2>
                        <a href="{{ route('expenses.index') }}" class="text-xs text-[var(--accent-blue)] hover:underline font-semibold">
                            {{ __('messages.view_all') }}
                        </a>
                    </div>

                    @if($recentExpenses->isEmpty())
                        <div class="text-center py-4">
                            <div class="w-10 h-10 bg-[var(--surface-muted)] rounded-full flex items-center justify-center mx-auto mb-2">
                                <svg class="w-5 h-5 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <p class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.no_recent_expenses') }}</p>
                        </div>
                    @else
                        <div class="space-y-1.5">
                            @foreach($recentExpenses as $expense)
                                @php
                                    $expCat = $expense->categoryModel ?? $categories->firstWhere('slug', $expense->category) ?? $categories->first();
                                    $expStyle = $expCat ? $expCat->style() : \App\Models\Category::COLOR_STYLES['blue'] + ['icon' => \App\Models\Category::ICON_PATHS['tag']];
                                @endphp
                                <a href="{{ route('expenses.edit', $expense->id) }}"
                                   class="flex items-center gap-3 p-2 hover:bg-[var(--surface-muted)] rounded-xl transition-colors">
                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $expStyle['bg'] }}">
                                        <svg class="w-4 h-4 {{ $expStyle['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $expStyle['icon'] }}"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-[var(--text)] truncate">{{ $expense->title }}</p>
                                        <p class="text-xs text-[var(--text-muted)]">
                                            {{ $expense->expense_date ? $expense->expense_date->format('d M Y') : 'N/A' }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-xs sm:text-sm font-semibold text-[var(--text)]">Rp {{ number_format($expense->amount, 0, ',', '.') }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Phase 4 Snapshot: Wallets, Upcoming Bills & Savings Goals -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
        <!-- Wallets Summary -->
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <h2 class="text-base font-bold text-[var(--text)]">{{ __('messages.nav_wallets') }}</h2>
                    <a href="{{ route('wallets.index') }}" class="text-xs font-semibold text-[var(--accent-blue)] hover:underline">{{ __('messages.manage_all') }}</a>
                </div>
                <p class="text-2xl font-bold text-[var(--text)]">Rp {{ number_format($totalWalletBalance, 0, ',', '.') }}</p>
                <p class="text-xs text-[var(--text-muted)] mt-1">
                    {{ __('messages.logged_income') }}: <span class="font-semibold text-[var(--success-text)]">Rp {{ number_format($monthlyIncomeLogged, 0, ',', '.') }}</span>
                </p>
            </div>
            <div class="space-y-1.5 pt-2 border-t border-[var(--border)]">
                @foreach($wallets->take(3) as $w)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[var(--text-muted)] truncate">{{ $w->name }}</span>
                        <span class="font-semibold text-[var(--text)] shrink-0">Rp {{ number_format($w->balance, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Upcoming Recurring Bills -->
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-base font-bold text-[var(--text)]">{{ __('messages.upcoming_bills') }}</h2>
                    <a href="{{ route('planning.index') }}" class="text-xs font-semibold text-[var(--accent-blue)] hover:underline">{{ __('messages.manage_all') }}</a>
                </div>
                @if($upcomingBills->isEmpty())
                    <p class="text-xs text-[var(--text-muted)] py-3">{{ __('messages.no_recurring_bills') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach($upcomingBills as $bill)
                            <div class="flex items-center justify-between gap-2 text-xs p-2 rounded-lg bg-[var(--bg)] border border-[var(--border)]">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[var(--text)] truncate">{{ $bill->title }}</p>
                                    <p class="text-[var(--text-muted)]">{{ $bill->next_due_date->format('d M Y') }}</p>
                                </div>
                                <span class="font-bold text-[var(--accent-blue)] shrink-0">Rp {{ number_format($bill->amount, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Savings Goals Progress -->
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-base font-bold text-[var(--text)]">{{ __('messages.savings_goals') }}</h2>
                    <a href="{{ route('planning.index') }}" class="text-xs font-semibold text-[var(--accent-blue)] hover:underline">{{ __('messages.manage_all') }}</a>
                </div>
                @if($savingsGoals->isEmpty())
                    <p class="text-xs text-[var(--text-muted)] py-3">{{ __('messages.no_savings_goals') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach($savingsGoals as $goal)
                            @php $gStyle = $goal->style(); $gPct = $goal->progressPercentage(); @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-[var(--text)] truncate">{{ $goal->name }}</span>
                                    <span class="font-bold text-[var(--text-muted)] shrink-0">{{ $gPct }}%</span>
                                </div>
                                <div class="w-full bg-[var(--surface-muted)] rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $gStyle['dot'] }}" style="width: {{ $gPct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- AI Monthly Insights Card (On-Demand Bilingual Coach) -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-purple-500 to-blue-600 flex items-center justify-center shrink-0 text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-[var(--text)]">{{ __('messages.ai_monthly_insights') }}</h2>
                    <p class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.ai_insights_subtitle') }}</p>
                </div>
            </div>
            <button type="button"
                    id="analyze-month-btn"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-purple-600 to-blue-600 hover:from-purple-700 hover:to-blue-700 text-white text-sm font-semibold transition-colors shadow-sm shrink-0">
                <span>✨ {{ __('messages.analyze_my_month') }}</span>
            </button>
        </div>

        <div id="ai-insights-result" class="hidden mt-4 pt-4 border-t border-[var(--border)] space-y-3" aria-live="polite">
            <p id="ai-insights-summary" class="text-sm font-semibold text-[var(--text)]"></p>
            <ul id="ai-insights-highlights" class="list-disc list-inside space-y-1 text-xs sm:text-sm text-[var(--text-muted)]"></ul>
            <div id="ai-insights-tip-box" class="bg-blue-500/10 border border-blue-500/25 rounded-xl p-3 text-xs sm:text-sm">
                <span class="font-semibold text-[var(--accent-blue)]">{{ __('messages.ai_insights_tip_label') }}:</span>
                <span id="ai-insights-tip" class="text-[var(--text)]"></span>
            </div>
        </div>
    </div>

    <!-- Spending Trend Chart (Dynamic Categories + Keyboard-Accessible Month Pills) -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-lg sm:text-xl font-bold text-[var(--text)]">{{ __('messages.spending_trend') }}</h2>
            <span id="chart-selected-label" class="text-xs font-semibold text-[var(--accent-blue)]"></span>
        </div>

        <div id="chart-month-buttons" class="flex gap-1.5 overflow-x-auto pb-2 mb-3" role="group" aria-label="{{ __('messages.month') }}"></div>

        <div id="chart-summary-chips" class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-4" aria-live="polite"></div>

        <div class="w-full overflow-x-auto" role="region" aria-label="{{ __('messages.spending_trend') }}" tabindex="0">
            <svg id="spending-trend-svg" viewBox="0 0 680 265" class="w-full min-w-[340px] h-auto select-none"></svg>
        </div>

        <div class="flex flex-wrap justify-center gap-4 mt-4 text-xs">
            @foreach($chartData['series'] as $s)
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full {{ $s['dot'] }}"></span>
                    <span class="text-[var(--text-muted)]">{{ $s['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // AI Monthly Insights on-demand button
    const analyzeBtn = document.getElementById('analyze-month-btn');
    const insightsBox = document.getElementById('ai-insights-result');
    const insightsSummary = document.getElementById('ai-insights-summary');
    const insightsHighlights = document.getElementById('ai-insights-highlights');
    const insightsTip = document.getElementById('ai-insights-tip');
    const analyzeLabel = @json(__('messages.analyze_my_month'));
    const analyzingLabel = @json(__('messages.analyzing_month'));
    const insightsErrorLabel = @json(__('messages.ai_insights_error'));

    if (analyzeBtn && insightsBox) {
        analyzeBtn.addEventListener('click', async function() {
            analyzeBtn.disabled = true;
            analyzeBtn.textContent = analyzingLabel;

            try {
                const res = await fetch('{{ route("home.aiInsights") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({})
                });
                const payload = await res.json();
                if (payload.success && payload.insight) {
                    insightsSummary.textContent = payload.insight.summary || '';
                    insightsHighlights.innerHTML = '';
                    (payload.insight.highlights || []).forEach(function(item) {
                        const li = document.createElement('li');
                        li.textContent = item;
                        insightsHighlights.appendChild(li);
                    });
                    insightsTip.textContent = payload.insight.tip || '';
                    insightsBox.classList.remove('hidden');
                } else if (typeof showInlineToast === 'function') {
                    showInlineToast(insightsErrorLabel, 'error');
                }
            } catch (err) {
                if (typeof showInlineToast === 'function') {
                    showInlineToast(insightsErrorLabel, 'error');
                }
            } finally {
                analyzeBtn.disabled = false;
                analyzeBtn.textContent = '✨ ' + analyzeLabel;
            }
        });
    }

    const chartData = @json($chartData);
    const labels = chartData.labels || [];
    const series = chartData.series || [];
    let selectedIdx = Math.max(0, labels.length - 1);

    function formatRp(value) {
        return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function renderTrendChart() {
        const svg = document.getElementById('spending-trend-svg');
        const chipsEl = document.getElementById('chart-summary-chips');
        const pillsEl = document.getElementById('chart-month-buttons');
        const labelEl = document.getElementById('chart-selected-label');
        if (!svg || !labels.length) return;

        pillsEl.innerHTML = labels.map((lbl, i) => {
            const active = i === selectedIdx;
            return `<button type="button" data-month-btn="${i}" aria-pressed="${active ? 'true' : 'false'}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors ${active ? 'bg-blue-600 text-white' : 'bg-[var(--surface-muted)] text-[var(--text-muted)] hover:text-[var(--text)]'}">${escapeHtml(lbl)}</button>`;
        }).join('');

        pillsEl.querySelectorAll('[data-month-btn]').forEach(btn => {
            btn.addEventListener('click', function() {
                selectedIdx = Number(this.dataset.monthBtn);
                renderTrendChart();
            });
        });

        const allValues = series.flatMap(s => (s.data || []).map(Number));
        const maxVal = Math.max(...allValues, 100000);
        let yMax;
        if (maxVal <= 100000) {
            yMax = Math.ceil(maxVal / 20000) * 20000;
        } else if (maxVal <= 1000000) {
            yMax = Math.ceil(maxVal / 200000) * 200000;
        } else {
            yMax = Math.ceil(maxVal / 500000) * 500000;
        }

        const W = 680, H = 265, padL = 66, padR = 20, padT = 16, padB = 36;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;
        const xFor = i => labels.length > 1 ? padL + (plotW * i) / (labels.length - 1) : padL + plotW / 2;
        const yFor = v => padT + plotH - (v / yMax) * plotH;

        let html = '';

        for (let step = 0; step <= 4; step++) {
            const val = (yMax / 4) * step;
            const y = yFor(val);
            const yLabel = val >= 1000000
                ? 'Rp ' + (val / 1000000).toFixed(1) + 'M'
                : (val >= 1000 ? 'Rp ' + Math.round(val / 1000) + 'k' : 'Rp ' + val);
            html += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="var(--border)" stroke-dasharray="3 3" />`;
            html += `<text x="${padL - 8}" y="${y + 4}" text-anchor="end" font-size="12" fill="var(--text-muted)">${yLabel}</text>`;
        }

        const sx = xFor(selectedIdx);
        html += `<line x1="${sx}" y1="${padT}" x2="${sx}" y2="${H - padB}" stroke="var(--accent-blue)" stroke-width="1.5" stroke-dasharray="4 4" opacity="0.65" />`;

        series.forEach(s => {
            const pts = (s.data || []).map((v, i) => [xFor(i), yFor(Number(v))]);
            if (!pts.length) return;
            const path = pts.map((p, i) => `${i === 0 ? 'M' : 'L'}${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' ');
            html += `<path d="${path}" fill="none" stroke="${s.stroke}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />`;
            pts.forEach((p, i) => {
                const r = i === selectedIdx ? 6 : 4;
                html += `<circle cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="${r}" fill="${s.stroke}" stroke="var(--surface)" stroke-width="2" />`;
            });
        });

        const colW = plotW / Math.max(labels.length, 1);
        labels.forEach((lbl, i) => {
            const x = xFor(i);
            const active = i === selectedIdx;
            html += `<text x="${x}" y="${H - 10}" text-anchor="middle" font-size="12" font-weight="${active ? '700' : '500'}" fill="${active ? 'var(--text)' : 'var(--text-muted)'}">${escapeHtml(lbl)}</text>`;
            html += `<rect x="${x - colW / 2}" y="${padT}" width="${colW}" height="${plotH + padB}" fill="transparent" class="cursor-pointer" data-month-idx="${i}" />`;
        });

        svg.innerHTML = html;
        svg.querySelectorAll('[data-month-idx]').forEach(rect => {
            rect.addEventListener('click', function() {
                selectedIdx = Number(this.dataset.monthIdx);
                renderTrendChart();
            });
        });

        labelEl.textContent = labels[selectedIdx] || '';
        chipsEl.innerHTML = series.map(s => {
            const val = (s.data || [])[selectedIdx] || 0;
            return `
                <div class="rounded-xl border border-[var(--border)] bg-[var(--bg)] px-3 py-2">
                    <div class="flex items-center gap-1.5 text-xs text-[var(--text-muted)]">
                        <span class="w-2.5 h-2.5 rounded-full ${s.dot} shrink-0"></span>
                        <span class="truncate">${escapeHtml(s.label)}</span>
                    </div>
                    <div class="text-xs sm:text-sm font-bold text-[var(--text)] mt-0.5">${formatRp(val)}</div>
                </div>
            `;
        }).join('');
    }

    renderTrendChart();
    window.addEventListener('themechange', renderTrendChart);
});
</script>

@endsection
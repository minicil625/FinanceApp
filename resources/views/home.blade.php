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

    $catStyles = [
        'transportation' => ['dot' => 'bg-purple-500', 'bg' => 'bg-purple-500/15', 'text' => 'text-[var(--cat-purple)]', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
        'food'           => ['dot' => 'bg-green-500',  'bg' => 'bg-green-500/15',  'text' => 'text-[var(--cat-green)]',  'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
        'home_utilities' => ['dot' => 'bg-orange-500', 'bg' => 'bg-orange-500/15', 'text' => 'text-[var(--cat-orange)]', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'entertainment'  => ['dot' => 'bg-pink-500',   'bg' => 'bg-pink-500/15',   'text' => 'text-[var(--cat-pink)]',   'icon' => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp

<div class="space-y-4 sm:space-y-6">

    <!-- Welcome Header -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl shadow-lg p-5 sm:p-7 text-white">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-3xl font-bold mb-1">
                    {{ __('messages.welcome', ['name' => session('user_name')]) }}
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
        <div class="bg-blue-500/10 border border-blue-500/30 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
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
            <a href="{{ route('profile.edit') }}#financial-settings"
               class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-colors shrink-0">
                {{ __('messages.onboarding_income_cta') }}
            </a>
        </div>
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
                    <!-- Total Spent -->
                    <div class="bg-blue-500/10 rounded-xl p-4 border border-blue-500/25">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-sm font-semibold text-[var(--accent-blue)]">{{ __('messages.total_spent') }}</h3>
                            <span class="text-xs text-[var(--text-muted)]">{{ __('messages.monthly') }}</span>
                        </div>
                        <p class="text-2xl font-bold text-[var(--text)]">Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
                    </div>

                    <!-- Remaining -->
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

                    <!-- Savings -->
                    <div class="bg-purple-500/10 rounded-xl p-4 border border-purple-500/25">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-sm font-semibold text-[var(--accent-purple)]">{{ __('messages.savings') }}</h3>
                            <span class="text-xs font-semibold text-[var(--accent-purple)]">{{ $user->savings_percentage }}%</span>
                        </div>
                        <p class="text-2xl font-bold text-[var(--accent-purple)]">Rp {{ number_format($savings, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="mt-6 pt-6 border-t border-[var(--border)]">
                <h3 class="font-semibold text-[var(--text)] text-base sm:text-lg mb-4">{{ __('messages.category_breakdown') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach(['transportation', 'food', 'home_utilities', 'entertainment'] as $cat)
                        @php
                            $catData = $categorySpending[$cat];
                            $percentage = $catData['budget'] > 0 ? ($catData['spent'] / $catData['budget']) * 100 : 0;
                            $isOverBudget = $catData['spent'] > $catData['budget'];
                            $style = $catStyles[$cat];
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-full {{ $style['dot'] }}"></span>
                                    <span class="font-medium text-[var(--text)]">{{ __('messages.category_' . $cat) }}</span>
                                </div>
                                <span class="font-semibold {{ $isOverBudget ? 'text-[var(--danger-text)]' : 'text-[var(--text-muted)]' }}">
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
                <!-- Hidden on mobile (< md) where the fixed bottom quick-nav already provides instant access -->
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
                                @php $expStyle = $catStyles[$expense->category] ?? $catStyles['entertainment']; @endphp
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

    <!-- Spending Trend Chart (Keyboard-accessible month pills + >=12px SVG labels) -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-lg sm:text-xl font-bold text-[var(--text)]">{{ __('messages.spending_trend') }}</h2>
            <span id="chart-selected-label" class="text-xs font-semibold text-[var(--accent-blue)]"></span>
        </div>

        <!-- Keyboard & Touch Month Selector Pills -->
        <div id="chart-month-buttons" class="flex gap-1.5 overflow-x-auto pb-2 mb-3" role="group" aria-label="{{ __('messages.month') }}"></div>

        <!-- Selected Month Category Summary Chips -->
        <div id="chart-summary-chips" class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-4" aria-live="polite"></div>

        <div class="w-full overflow-x-auto" role="region" aria-label="{{ __('messages.spending_trend') }}" tabindex="0">
            <svg id="spending-trend-svg" viewBox="0 0 680 265" class="w-full min-w-[340px] h-auto select-none"></svg>
        </div>

        <div class="flex flex-wrap justify-center gap-4 mt-4 text-xs">
            @foreach(['transportation', 'food', 'home_utilities', 'entertainment'] as $cat)
                <div class="flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full {{ $catStyles[$cat]['dot'] }}"></span>
                    <span class="text-[var(--text-muted)]">{{ __('messages.category_' . $cat) }}</span>
                </div>
            @endforeach
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartData = @json($chartData);
    const categoryMeta = [
        { key: 'transportation', label: @json(__('messages.category_transportation')), stroke: '#a855f7', dot: 'bg-purple-500' },
        { key: 'food',           label: @json(__('messages.category_food')),           stroke: '#22c55e', dot: 'bg-green-500'  },
        { key: 'home_utilities', label: @json(__('messages.category_home_utilities')), stroke: '#f97316', dot: 'bg-orange-500' },
        { key: 'entertainment',  label: @json(__('messages.category_entertainment')),  stroke: '#ec4899', dot: 'bg-pink-500'   }
    ];

    const labels = chartData.labels || [];
    let selectedIdx = Math.max(0, labels.length - 1);

    function formatRp(value) {
        return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    }

    function renderTrendChart() {
        const svg = document.getElementById('spending-trend-svg');
        const chipsEl = document.getElementById('chart-summary-chips');
        const pillsEl = document.getElementById('chart-month-buttons');
        const labelEl = document.getElementById('chart-selected-label');
        if (!svg || !labels.length) return;

        // Render keyboard-accessible month selector buttons
        pillsEl.innerHTML = labels.map((lbl, i) => {
            const active = i === selectedIdx;
            return `<button type="button" data-month-btn="${i}" aria-pressed="${active ? 'true' : 'false'}" class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors ${active ? 'bg-blue-600 text-white' : 'bg-[var(--surface-muted)] text-[var(--text-muted)] hover:text-[var(--text)]'}">${lbl}</button>`;
        }).join('');

        pillsEl.querySelectorAll('[data-month-btn]').forEach(btn => {
            btn.addEventListener('click', function() {
                selectedIdx = Number(this.dataset.monthBtn);
                renderTrendChart();
            });
        });

        const allValues = categoryMeta.flatMap(c => (chartData[c.key] || []).map(Number));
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

        categoryMeta.forEach(cat => {
            const series = (chartData[cat.key] || []).map(Number);
            const pts = series.map((v, i) => [xFor(i), yFor(v)]);
            if (!pts.length) return;
            const path = pts.map((p, i) => `${i === 0 ? 'M' : 'L'}${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' ');
            html += `<path d="${path}" fill="none" stroke="${cat.stroke}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />`;
            pts.forEach((p, i) => {
                const r = i === selectedIdx ? 6 : 4;
                html += `<circle cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="${r}" fill="${cat.stroke}" stroke="var(--surface)" stroke-width="2" />`;
            });
        });

        const colW = plotW / Math.max(labels.length, 1);
        labels.forEach((lbl, i) => {
            const x = xFor(i);
            const active = i === selectedIdx;
            html += `<text x="${x}" y="${H - 10}" text-anchor="middle" font-size="12" font-weight="${active ? '700' : '500'}" fill="${active ? 'var(--text)' : 'var(--text-muted)'}">${lbl}</text>`;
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
        chipsEl.innerHTML = categoryMeta.map(cat => {
            const val = (chartData[cat.key] || [])[selectedIdx] || 0;
            return `
                <div class="rounded-xl border border-[var(--border)] bg-[var(--bg)] px-3 py-2">
                    <div class="flex items-center gap-1.5 text-xs text-[var(--text-muted)]">
                        <span class="w-2.5 h-2.5 rounded-full ${cat.dot} shrink-0"></span>
                        <span class="truncate">${cat.label}</span>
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
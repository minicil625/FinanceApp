@extends('layouts.app')
@section('title', __('messages.my_expenses'))

@section('content')

@php
    $catStyles = [
        'transportation' => ['bg' => 'bg-purple-500/15', 'text' => 'text-[var(--cat-purple)]', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
        'food'           => ['bg' => 'bg-green-500/15',  'text' => 'text-[var(--cat-green)]',  'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
        'home_utilities' => ['bg' => 'bg-orange-500/15', 'text' => 'text-[var(--cat-orange)]', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'entertainment'  => ['bg' => 'bg-pink-500/15',   'text' => 'text-[var(--cat-pink)]',   'icon' => 'M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
    $totalProgress = $totalBudget > 0 ? min(($totalSpent / $totalBudget) * 100, 100) : 0;
    $hasCustomFilters = ((int) $month !== (int) now()->month) || ((int) $year !== (int) now()->year) || ($category !== 'all');
@endphp

<div class="space-y-5">

    <!-- Back Button -->
    <div>
        <a href="{{ route('home') }}"
           class="inline-flex items-center gap-2 text-[var(--text-muted)] hover:text-[var(--text)] font-medium text-sm group">
            <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>{{ __('messages.back_to_home') }}</span>
        </a>
    </div>

    <!-- Header Section -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[var(--text)] mb-1">
                    {{ __('messages.my_expenses') }}
                </h1>
                <p class="text-sm text-[var(--text-muted)]">{{ __('messages.manage_track_expenses') }}</p>
            </div>

            <a href="{{ route('expenses.create') }}"
               class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-5 py-3 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>{{ __('messages.add_expense') }}</span>
            </a>
        </div>
    </div>

    <!-- Budget Overview Cards -->
    <div class="grid md:grid-cols-2 gap-4 sm:gap-6">
        <!-- Total Budget Card -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl shadow-lg p-6 text-white">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold bg-white/20 px-3 py-1 rounded-full">{{ __('messages.monthly') }}</span>
                <span class="text-xs text-blue-100">{{ __('messages.month_' . $month) }} {{ $year }}</span>
            </div>
            <h3 class="text-base font-medium mb-1">{{ __('messages.total_budget') }}</h3>
            <p class="text-3xl font-bold mb-4">Rp {{ number_format($totalBudget, 0, ',', '.') }}</p>
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-blue-50">
                <span>{{ __('messages.spent') }}: Rp {{ number_format($totalSpent, 0, ',', '.') }}</span>
                <span>{{ __('messages.remaining') }}: Rp {{ number_format($totalRemaining, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Monthly Progress Card -->
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-6 flex flex-col justify-center">
            <h3 class="text-base font-semibold text-[var(--text)] mb-4">{{ __('messages.spending_progress') }}</h3>
            <div class="space-y-2">
                <div class="flex justify-between text-sm text-[var(--text-muted)]">
                    <span>{{ __('messages.total_spent') }}</span>
                    <span class="font-semibold text-[var(--text)]">{{ $totalBudget > 0 ? number_format(($totalSpent / $totalBudget) * 100, 1) : 0 }}%</span>
                </div>
                <div class="w-full bg-[var(--surface-muted)] rounded-full h-3.5 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3.5 rounded-full transition-all duration-300"
                         style="width: {{ $totalProgress }}%"></div>
                </div>
                <div class="flex justify-between text-xs text-[var(--text-muted)]">
                    <span>Rp 0</span>
                    <span>Rp {{ number_format($totalBudget, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Budget Cards -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <h2 class="text-xl font-bold text-[var(--text)] mb-4">{{ __('messages.category_budgets') }}</h2>

        <div class="grid md:grid-cols-2 gap-4">
            @foreach(['transportation', 'food', 'home_utilities', 'entertainment'] as $cat)
                @php
                    $style = $catStyles[$cat];
                    $catInfo = $categorySpending[$cat];
                    $isOver = $catInfo['percentage'] > 100;
                @endphp
                <div class="bg-[var(--bg)] rounded-xl p-4 sm:p-5 border border-[var(--border)]">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $style['bg'] }}">
                                <svg class="w-5 h-5 {{ $style['text'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $style['icon'] }}"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-[var(--text)] text-sm sm:text-base">{{ __('messages.category_' . $cat) }}</h3>
                                <p class="text-xs text-[var(--text-muted)]">
                                    {{ $categoryPercentages[$cat] }}% {{ __('messages.of_budget') }}
                                </p>
                            </div>
                        </div>
                        <span class="text-sm font-bold {{ $isOver ? 'text-[var(--danger-text)]' : 'text-[var(--text)]' }}">
                            {{ number_format($catInfo['percentage'], 0) }}%
                        </span>
                    </div>

                    <div class="mb-3">
                        <div class="w-full bg-[var(--surface-muted)] rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full transition-all duration-300 {{ $isOver ? 'bg-red-500' : 'bg-blue-500' }}"
                                 style="width: {{ min($catInfo['percentage'], 100) }}%"></div>
                        </div>
                    </div>

                    <div class="flex justify-between text-xs sm:text-sm">
                        <div>
                            <p class="text-[var(--text-muted)]">{{ __('messages.spent') }}</p>
                            <p class="font-semibold text-[var(--text)]">Rp {{ number_format($catInfo['spent'], 0, ',', '.') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[var(--text-muted)]">{{ __('messages.budget') }}</p>
                            <p class="font-semibold text-[var(--text)]">Rp {{ number_format($catInfo['budget'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if($catInfo['remaining'] < 0)
                        <div class="mt-3 text-xs text-[var(--danger-text)] bg-red-500/10 px-3 py-2 rounded-lg font-medium">
                            ⚠️ {{ __('messages.over_budget') }}: Rp {{ number_format(abs($catInfo['remaining']), 0, ',', '.') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Filters (Auto-submit on change + Reset button) -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h3 class="font-semibold text-[var(--text)]">{{ __('messages.filter_expenses') }}</h3>
            @if($hasCustomFilters)
                <a href="{{ route('expenses.index') }}" class="text-xs font-semibold text-[var(--accent-blue)] hover:underline">
                    {{ __('messages.reset') }}
                </a>
            @endif
        </div>
        <form id="expense-filter-form" method="GET" action="{{ route('expenses.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label for="filter-month" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.month') }}</label>
                <select id="filter-month" name="month" data-auto-submit class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                            {{ __('messages.month_' . $m) }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="filter-year" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.year') }}</label>
                <select id="filter-year" name="year" data-auto-submit class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="filter-category" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.category') }}</label>
                <select id="filter-category" name="category" data-auto-submit class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    <option value="all" {{ $category === 'all' ? 'selected' : '' }}>{{ __('messages.all_categories') }}</option>
                    <option value="transportation" {{ $category === 'transportation' ? 'selected' : '' }}>{{ __('messages.category_transportation') }}</option>
                    <option value="food" {{ $category === 'food' ? 'selected' : '' }}>{{ __('messages.category_food') }}</option>
                    <option value="home_utilities" {{ $category === 'home_utilities' ? 'selected' : '' }}>{{ __('messages.category_home_utilities') }}</option>
                    <option value="entertainment" {{ $category === 'entertainment' ? 'selected' : '' }}>{{ __('messages.category_entertainment') }}</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors">
                    {{ __('messages.apply_filters') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Expenses List -->
    @if($expenses->isEmpty())
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-10 text-center">
            <div class="w-16 h-16 bg-[var(--surface-muted)] rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-[var(--text)] mb-2">{{ __('messages.no_expenses_found') }}</h3>
            <p class="text-sm text-[var(--text-muted)] mb-5">{{ __('messages.no_expenses_description') }}</p>
            <a href="{{ route('expenses.create') }}"
               class="inline-flex items-center gap-2 bg-blue-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span>{{ __('messages.add_first_expense') }}</span>
            </a>
        </div>
    @else
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            @foreach ($expenses as $expense)
                @php $expStyle = $catStyles[$expense->category] ?? $catStyles['entertainment']; @endphp
                <article class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] hover:border-blue-500/40 transition-colors overflow-hidden flex flex-col justify-between">
                    <!-- Card Header -->
                    <div class="bg-[var(--bg)]/60 p-5 border-b border-[var(--border)]">
                        <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full mb-2.5 {{ $expStyle['bg'] }} {{ $expStyle['text'] }}">
                            {{ __('messages.category_' . $expense->category) }}
                        </span>
                        <h3 class="text-base font-semibold text-[var(--text)] mb-1">{{ $expense->title }}</h3>
                        <p class="text-2xl font-bold text-[var(--accent-blue)]">
                            Rp {{ number_format($expense->amount, 0, ',', '.') }}
                        </p>
                        @if($expense->details)
                            <p class="text-xs sm:text-sm text-[var(--text-muted)] mt-2">{{ Str::limit($expense->details, 60) }}</p>
                        @endif
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 space-y-3">
                        <!-- Date -->
                        <div class="flex items-center gap-2.5 text-xs sm:text-sm text-[var(--text-muted)]">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <span>{{ $expense->expense_date ? $expense->expense_date->format('d M Y, H:i') : '-' }}</span>
                        </div>

                        <!-- Receipt Info -->
                        <div class="flex items-center gap-2.5 text-xs sm:text-sm">
                            <svg class="w-4 h-4 text-[var(--text-muted)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                            </svg>
                            @if ($expense->receipt)
                                <a href="{{ route('expenses.receipt', $expense->id) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="text-[var(--accent-blue)] hover:underline font-medium">
                                    {{ __('messages.view') }}
                                </a>
                            @else
                                <span class="text-[var(--text-muted)]">{{ __('messages.no_file') }}</span>
                            @endif
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex gap-2.5 pt-3 border-t border-[var(--border)]">
                            <a href="{{ route('expenses.edit', $expense->id) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 bg-[var(--surface-muted)] text-[var(--text)] px-4 py-2 rounded-xl text-sm font-medium hover:opacity-85 transition-opacity">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                                <span>{{ __('messages.edit') }}</span>
                            </a>

                            <form id="delete-form-{{ $expense->id }}"
                                  action="{{ route('expenses.destroy', $expense->id) }}"
                                  method="POST">
                                @csrf
                                <button type="button"
                                        data-delete-form="delete-form-{{ $expense->id }}"
                                        data-delete-title="{{ $expense->title }}"
                                        class="inline-flex items-center justify-center gap-1.5 bg-red-500/10 text-[var(--danger-text)] px-4 py-2 rounded-xl text-sm font-medium hover:bg-red-500/20 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    <span>{{ __('messages.delete') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

</div>

<!-- Accessible Native Confirmation Dialog -->
<dialog id="delete-expense-dialog"
        closedby="any"
        aria-labelledby="delete-dialog-title"
        class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-sm w-[calc(100%-2rem)]">
    <h1 id="delete-dialog-title" class="text-lg font-bold mb-2">{{ __('messages.delete') }}</h1>
    <p id="delete-dialog-message" class="text-sm text-[var(--text-muted)] mb-6">{{ __('messages.confirm_delete') }}</p>
    <form method="dialog" class="flex gap-3 justify-end">
        <button value="cancel" autofocus class="px-4 py-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] text-sm font-medium hover:opacity-85">
            {{ __('messages.cancel') }}
        </button>
        <button value="delete" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700">
            {{ __('messages.delete') }}
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit filters on dropdown change
    const filterForm = document.getElementById('expense-filter-form');
    if (filterForm) {
        filterForm.querySelectorAll('[data-auto-submit]').forEach(function(select) {
            select.addEventListener('change', function() { filterForm.submit(); });
        });
    }

    const dialog = document.getElementById('delete-expense-dialog');
    const messageEl = document.getElementById('delete-dialog-message');
    const defaultMsg = @json(__('messages.confirm_delete'));
    let pendingFormId = null;

    document.querySelectorAll('[data-delete-form]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            pendingFormId = this.dataset.deleteForm;
            const title = this.dataset.deleteTitle;
            messageEl.textContent = title ? defaultMsg + ' (' + title + ')' : defaultMsg;
            dialog.showModal();
        });
    });

    dialog.addEventListener('close', function() {
        const result = dialog.returnValue;
        dialog.returnValue = '';
        if (result === 'delete' && pendingFormId) {
            const form = document.getElementById(pendingFormId);
            if (form) form.submit();
        }
        pendingFormId = null;
    });
});
</script>

@endsection
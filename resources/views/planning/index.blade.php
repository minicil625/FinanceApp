@extends('layouts.app')
@section('title', __('messages.planning_title'))

@section('content')

@php
    $goalOverallPct = $totalGoalTarget > 0 ? min(100, round(($totalGoalSaved / $totalGoalTarget) * 100, 1)) : 0;
@endphp

<div class="space-y-6">

    <!-- Header -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--text)]">{{ __('messages.planning_title') }}</h1>
        <p class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.planning_subtitle') }}</p>
    </div>

    <!-- Summary KPIs -->
    <div class="grid sm:grid-cols-2 gap-4">
        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5">
            <p class="text-xs font-medium text-[var(--text-muted)]">{{ __('messages.est_monthly_bills') }}</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--text)] mt-1">Rp {{ number_format($monthlyBillsTotal, 0, ',', '.') }}</p>
            <p class="text-xs text-[var(--text-muted)] mt-1">{{ $recurringBills->where('is_active', true)->count() }} {{ __('messages.active') }}</p>
        </div>

        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-[var(--text-muted)]">{{ __('messages.savings_goals') }}</p>
                <span class="text-xs font-bold text-[var(--success-text)]">{{ $goalOverallPct }}%</span>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--success-text)] mt-1">Rp {{ number_format($totalGoalSaved, 0, ',', '.') }}</p>
            <p class="text-xs text-[var(--text-muted)] mt-1">/ Rp {{ number_format($totalGoalTarget, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Recurring Bills & Subscriptions -->
    <section class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 space-y-5">
        <h2 class="text-lg sm:text-xl font-bold text-[var(--text)]">{{ __('messages.recurring_bills') }}</h2>

        @if($recurringBills->isEmpty())
            <p class="text-sm text-[var(--text-muted)] py-4 text-center">{{ __('messages.no_recurring_bills') }}</p>
        @else
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($recurringBills as $bill)
                    @php
                        $daysUntil = now()->startOfDay()->diffInDays($bill->next_due_date->copy()->startOfDay(), false);
                        $catStyle = $bill->category ? $bill->category->style() : \App\Models\Category::COLOR_STYLES['blue'];
                    @endphp
                    <div class="bg-[var(--bg)] rounded-xl border border-[var(--border)] p-4 space-y-3 {{ !$bill->is_active ? 'opacity-65' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    @if($bill->category)
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $catStyle['bg'] }} {{ $catStyle['text'] }}">
                                            {{ $bill->category->displayName() }}
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-[var(--surface-muted)] text-[var(--text-muted)]">
                                        {{ __('messages.freq_' . $bill->frequency) }}
                                    </span>
                                    @if(!$bill->is_active)
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-500/15 text-[var(--warning-text)]">{{ __('messages.paused') }}</span>
                                    @elseif($daysUntil < 0)
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-500/15 text-[var(--danger-text)]">{{ __('messages.overdue') }}</span>
                                    @elseif($daysUntil <= 5)
                                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-500/15 text-[var(--warning-text)]">{{ __('messages.due_soon') }}</span>
                                    @endif
                                </div>
                                <h3 class="font-semibold text-[var(--text)]">{{ $bill->title }}</h3>
                                <p class="text-xs text-[var(--text-muted)]">
                                    {{ __('messages.next_due_date') }}: {{ $bill->next_due_date->format('d M Y') }}
                                    @if($bill->wallet) &middot; {{ $bill->wallet->name }} @endif
                                </p>
                            </div>
                            <p class="text-base font-bold text-[var(--accent-blue)] shrink-0">Rp {{ number_format($bill->amount, 0, ',', '.') }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2 pt-2 border-t border-[var(--border)]">
                            <form action="{{ route('planning.recurring.pay', $bill) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                                    {{ __('messages.pay_now') }}
                                </button>
                            </form>
                            <form action="{{ route('planning.recurring.toggle', $bill) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[var(--surface-muted)] text-[var(--text)] text-xs font-semibold hover:opacity-85">
                                    {{ $bill->is_active ? __('messages.pause') : __('messages.resume') }}
                                </button>
                            </form>
                            <button type="button"
                                    data-confirm-delete-url="{{ route('planning.recurring.destroy', $bill) }}"
                                    data-confirm-delete-name="{{ $bill->title }}"
                                    class="ml-auto px-3 py-1.5 rounded-lg bg-red-500/10 text-[var(--danger-text)] text-xs font-semibold hover:bg-red-500/20">
                                {{ __('messages.delete') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Add Recurring Bill Form -->
        <div class="pt-4 border-t border-[var(--border)]">
            <h3 class="text-sm font-semibold text-[var(--text)] mb-3">{{ __('messages.add_recurring_bill') }}</h3>
            <form action="{{ route('planning.recurring.store') }}" method="POST" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @csrf
                <div>
                    <label for="rec-title" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.title') }}</label>
                    <input id="rec-title" type="text" name="title" value="{{ old('title') }}" required maxlength="120"
                           placeholder="Netflix, IndiHome, Kos..."
                           @error('title', 'recurringCreate') aria-invalid="true" aria-describedby="err-rec-title" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('title', 'recurringCreate')<p id="err-rec-title" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rec-amount" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.amount') }} (Rp)</label>
                    <input id="rec-amount" type="number" name="amount" inputmode="numeric" min="1" value="{{ old('amount') }}" required
                           data-rp-target="rec-rp-hint" placeholder="0"
                           @error('amount', 'recurringCreate') aria-invalid="true" aria-describedby="err-rec-amount" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    <p id="rec-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] mt-1 hidden" aria-live="polite"></p>
                    @error('amount', 'recurringCreate')<p id="err-rec-amount" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rec-category" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.category') }}</label>
                    <select id="rec-category" name="category_id" required
                            @error('category_id', 'recurringCreate') aria-invalid="true" aria-describedby="err-rec-category" @enderror
                            class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->displayName() }}</option>
                        @endforeach
                    </select>
                    @error('category_id', 'recurringCreate')<p id="err-rec-category" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rec-wallet" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.wallet_optional') }}</label>
                    <select id="rec-wallet" name="wallet_id" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        <option value="">{{ __('messages.no_wallet_linked') }}</option>
                        @foreach($wallets as $wallet)
                            <option value="{{ $wallet->id }}" {{ (string) old('wallet_id') === (string) $wallet->id ? 'selected' : '' }}>{{ $wallet->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rec-freq" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.frequency') }}</label>
                    <select id="rec-freq" name="frequency"
                            @error('frequency', 'recurringCreate') aria-invalid="true" aria-describedby="err-rec-freq" @enderror
                            class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @foreach(\App\Models\RecurringExpense::FREQUENCIES as $freq)
                            <option value="{{ $freq }}" {{ old('frequency', 'monthly') === $freq ? 'selected' : '' }}>{{ __('messages.freq_' . $freq) }}</option>
                        @endforeach
                    </select>
                    @error('frequency', 'recurringCreate')<p id="err-rec-freq" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rec-due" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.next_due_date') }}</label>
                    <input id="rec-due" type="date" name="next_due_date" value="{{ old('next_due_date', now()->format('Y-m-d')) }}" required
                           @error('next_due_date', 'recurringCreate') aria-invalid="true" aria-describedby="err-rec-due" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('next_due_date', 'recurringCreate')<p id="err-rec-due" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                        {{ __('messages.add_recurring_bill') }}
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Savings Goals (Sinking Funds) -->
    <section class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 space-y-5">
        <h2 class="text-lg sm:text-xl font-bold text-[var(--text)]">{{ __('messages.savings_goals') }}</h2>

        @if($savingsGoals->isEmpty())
            <p class="text-sm text-[var(--text-muted)] py-4 text-center">{{ __('messages.no_savings_goals') }}</p>
        @else
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($savingsGoals as $goal)
                    @php
                        $gStyle = $goal->style();
                        $pct = $goal->progressPercentage();
                    @endphp
                    <div class="bg-[var(--bg)] rounded-xl border border-[var(--border)] p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $gStyle['dot'] }} shrink-0" aria-hidden="true"></span>
                                    <h3 class="font-semibold text-[var(--text)] truncate">{{ $goal->name }}</h3>
                                </div>
                                @if($goal->target_date)
                                    <p class="text-xs text-[var(--text-muted)] mt-0.5">{{ $goal->target_date->format('d M Y') }}</p>
                                @endif
                            </div>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $goal->isCompleted() ? 'bg-emerald-500/15 text-[var(--success-text)]' : $gStyle['bg'] . ' ' . $gStyle['text'] }}">
                                {{ $goal->isCompleted() ? __('messages.goal_completed') : $pct . '%' }}
                            </span>
                        </div>

                        <div class="w-full bg-[var(--surface-muted)] rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full {{ $gStyle['dot'] }} transition-all duration-300" style="width: {{ $pct }}%"></div>
                        </div>

                        <div class="flex justify-between text-xs sm:text-sm">
                            <span class="font-bold text-[var(--text)]">Rp {{ number_format($goal->current_amount, 0, ',', '.') }}</span>
                            <span class="text-[var(--text-muted)]">/ Rp {{ number_format($goal->target_amount, 0, ',', '.') }}</span>
                        </div>

                        <form action="{{ route('planning.goals.contribute', $goal) }}" method="POST" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[var(--border)]">
                            @csrf
                            <input type="number" name="amount" inputmode="numeric" min="1" required placeholder="Rp 100000" aria-label="{{ __('messages.amount') }}" class="app-input flex-1 min-w-[110px] px-2.5 py-1.5 rounded-lg text-xs">
                            <select name="wallet_id" aria-label="{{ __('messages.wallet_optional') }}" class="app-input px-2 py-1.5 rounded-lg text-xs">
                                <option value="">{{ __('messages.no_wallet_linked') }}</option>
                                @foreach($wallets as $wallet)
                                    <option value="{{ $wallet->id }}">{{ $wallet->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" name="action" value="deposit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                + {{ __('messages.contribute') }}
                            </button>
                            <button type="submit" name="action" value="withdraw" class="px-3 py-1.5 rounded-lg bg-[var(--surface-muted)] text-[var(--text)] text-xs font-semibold">
                                &minus; {{ __('messages.withdraw') }}
                            </button>
                        </form>

                        <div class="text-right">
                            <button type="button"
                                    data-confirm-delete-url="{{ route('planning.goals.destroy', $goal) }}"
                                    data-confirm-delete-name="{{ $goal->name }}"
                                    class="text-xs font-medium text-[var(--danger-text)] hover:underline">
                                {{ __('messages.delete') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Add Savings Goal Form -->
        <div class="pt-4 border-t border-[var(--border)]">
            <h3 class="text-sm font-semibold text-[var(--text)] mb-3">{{ __('messages.add_savings_goal') }}</h3>
            <form action="{{ route('planning.goals.store') }}" method="POST" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-start">
                @csrf
                <div>
                    <label for="goal-name" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.goal_name') }}</label>
                    <input id="goal-name" type="text" name="name" value="{{ old('name') }}" required maxlength="120"
                           placeholder="{{ __('messages.goal_name_placeholder') }}"
                           @error('name', 'goalCreate') aria-invalid="true" aria-describedby="err-goal-name" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('name', 'goalCreate')<p id="err-goal-name" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="goal-target" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.target_amount') }} (Rp)</label>
                    <input id="goal-target" type="number" name="target_amount" inputmode="numeric" min="1" value="{{ old('target_amount') }}" required
                           data-rp-target="goal-target-rp" placeholder="0"
                           @error('target_amount', 'goalCreate') aria-invalid="true" aria-describedby="err-goal-target" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    <p id="goal-target-rp" class="text-xs font-semibold text-[var(--success-text)] mt-1 hidden" aria-live="polite"></p>
                    @error('target_amount', 'goalCreate')<p id="err-goal-target" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="goal-current" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.current_saved') }} (Rp)</label>
                    <input id="goal-current" type="number" name="current_amount" inputmode="numeric" min="0" value="{{ old('current_amount', 0) }}"
                           @error('current_amount', 'goalCreate') aria-invalid="true" aria-describedby="err-goal-current" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('current_amount', 'goalCreate')<p id="err-goal-current" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="goal-date" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.target_date_optional') }}</label>
                    <input id="goal-date" type="date" name="target_date" value="{{ old('target_date') }}"
                           @error('target_date', 'goalCreate') aria-invalid="true" aria-describedby="err-goal-date" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('target_date', 'goalCreate')<p id="err-goal-date" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="goal-color" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.category_color') }}</label>
                    <select id="goal-color" name="color" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @foreach(array_keys(\App\Models\Category::COLOR_STYLES) as $cKey)
                            <option value="{{ $cKey }}" {{ old('color', 'green') === $cKey ? 'selected' : '' }}>{{ ucfirst($cKey) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                        {{ __('messages.add_savings_goal') }}
                    </button>
                </div>
            </form>
        </div>
    </section>

</div>

<!-- Native Delete Confirmation Dialog -->
<dialog id="planning-delete-dialog"
        closedby="any"
        aria-labelledby="planning-delete-title"
        class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-sm w-[calc(100%-2rem)]">
    <h2 id="planning-delete-title" class="text-lg font-bold mb-2">{{ __('messages.delete') }}</h2>
    <p id="planning-delete-message" class="text-sm text-[var(--text-muted)] mb-6"></p>
    <form id="planning-delete-form" method="POST" action="" class="flex gap-3 justify-end">
        @csrf
        <button type="button" onclick="document.getElementById('planning-delete-dialog').close()"
                class="px-4 py-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] text-sm font-medium hover:opacity-85">
            {{ __('messages.cancel') }}
        </button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700">
            {{ __('messages.delete') }}
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const delDialog = document.getElementById('planning-delete-dialog');
    const delForm = document.getElementById('planning-delete-form');
    const delMsg = document.getElementById('planning-delete-message');
    const deleteVerb = @json(__('messages.delete'));
    if (delDialog && delForm) {
        document.querySelectorAll('[data-confirm-delete-url]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                delForm.action = this.dataset.confirmDeleteUrl;
                const name = this.dataset.confirmDeleteName || '';
                delMsg.textContent = name ? deleteVerb + ' "' + name + '"?' : deleteVerb + '?';
                delDialog.showModal();
            });
        });
    }
});
</script>

@endsection

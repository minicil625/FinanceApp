@extends('layouts.app')
@section('title', __('messages.wallets_title'))

@section('content')

<div class="space-y-6">

    <!-- Header -->
    <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[var(--text)]">{{ __('messages.wallets_title') }}</h1>
                <p class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.wallets_subtitle') }}</p>
            </div>
            <form method="GET" action="{{ route('wallets.index') }}" class="flex items-center gap-2">
                <select name="month" onchange="this.form.submit()" aria-label="{{ __('messages.month') }}" class="app-input px-3 py-2 rounded-xl text-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ __('messages.month_' . $m) }}</option>
                    @endfor
                </select>
                <select name="year" onchange="this.form.submit()" aria-label="{{ __('messages.year') }}" class="app-input px-3 py-2 rounded-xl text-sm">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>
        </div>
    </div>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-2xl p-5 text-white shadow-lg">
            <p class="text-xs font-medium text-blue-100">{{ __('messages.total_balance') }}</p>
            <p class="text-2xl sm:text-3xl font-bold mt-1">Rp {{ number_format($totalBalance, 0, ',', '.') }}</p>
            <p class="text-xs text-blue-100 mt-1">{{ $wallets->count() }} {{ __('messages.nav_wallets') }}</p>
        </div>

        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5">
            <p class="text-xs font-medium text-[var(--text-muted)]">{{ __('messages.logged_income') }} ({{ __('messages.month_' . $month) }})</p>
            <p class="text-2xl sm:text-3xl font-bold text-[var(--success-text)] mt-1">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</p>
            <p class="text-xs text-[var(--text-muted)] mt-1">{{ __('messages.spent') }}: Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</p>
        </div>

        <div class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5">
            <p class="text-xs font-medium text-[var(--text-muted)]">{{ __('messages.net_cashflow') }} ({{ __('messages.month_' . $month) }})</p>
            <p class="text-2xl sm:text-3xl font-bold mt-1 {{ $netCashflow >= 0 ? 'text-[var(--success-text)]' : 'text-[var(--danger-text)]' }}">
                {{ $netCashflow >= 0 ? '+' : '-' }}Rp {{ number_format(abs($netCashflow), 0, ',', '.') }}
            </p>
            <p class="text-xs text-[var(--text-muted)] mt-1">{{ __('messages.logged_income') }} &minus; {{ __('messages.spent') }}</p>
        </div>
    </div>

    <!-- My Wallets Grid -->
    <section class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 space-y-5">
        <h2 class="text-lg sm:text-xl font-bold text-[var(--text)]">{{ __('messages.my_wallets') }}</h2>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($wallets as $wallet)
                @php $wStyle = $wallet->style(); @endphp
                <div class="bg-[var(--bg)] rounded-xl border border-[var(--border)] p-4 flex flex-col justify-between gap-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-xl {{ $wStyle['bg'] }} {{ $wStyle['text'] }} flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="font-semibold text-[var(--text)] truncate">{{ $wallet->name }}</h3>
                                <span class="text-xs text-[var(--text-muted)]">{{ __('messages.wallet_type_' . $wallet->type) }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button"
                                    data-edit-wallet-url="{{ route('wallets.update', $wallet) }}"
                                    data-edit-wallet-name="{{ $wallet->name }}"
                                    data-edit-wallet-type="{{ $wallet->type }}"
                                    data-edit-wallet-balance="{{ $wallet->balance }}"
                                    data-edit-wallet-color="{{ $wallet->color }}"
                                    aria-label="{{ __('messages.edit_wallet') }} {{ $wallet->name }}"
                                    class="p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--accent-blue)] hover:bg-blue-500/10">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </button>
                            @if($wallets->count() > 1)
                                <button type="button"
                                        data-confirm-delete-url="{{ route('wallets.destroy', $wallet) }}"
                                        data-confirm-delete-name="{{ $wallet->name }}"
                                        aria-label="{{ __('messages.delete') }} {{ $wallet->name }}"
                                        class="p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--danger-text)] hover:bg-red-500/10">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    <p class="text-xl font-bold {{ $wallet->balance >= 0 ? 'text-[var(--text)]' : 'text-[var(--danger-text)]' }}">
                        {{ $wallet->balance < 0 ? '-' : '' }}Rp {{ number_format(abs($wallet->balance), 0, ',', '.') }}
                    </p>
                </div>
            @endforeach
        </div>

        <!-- Add Wallet Form -->
        <div class="pt-4 border-t border-[var(--border)]">
            <h3 class="text-sm font-semibold text-[var(--text)] mb-3">{{ __('messages.add_wallet') }}</h3>
            <form action="{{ route('wallets.store') }}" method="POST" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-start">
                @csrf
                <div>
                    <label for="wallet-name" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.wallet_name') }}</label>
                    <input id="wallet-name" type="text" name="name" value="{{ old('name') }}" required maxlength="80"
                           placeholder="{{ __('messages.wallet_name_placeholder') }}"
                           @error('name', 'walletCreate') aria-invalid="true" aria-describedby="err-wallet-name" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('name', 'walletCreate')<p id="err-wallet-name" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="wallet-type" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.wallet_type') }}</label>
                    <select id="wallet-type" name="type"
                            @error('type', 'walletCreate') aria-invalid="true" aria-describedby="err-wallet-type" @enderror
                            class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @foreach(\App\Models\Wallet::TYPES as $wType)
                            <option value="{{ $wType }}" {{ old('type') === $wType ? 'selected' : '' }}>{{ __('messages.wallet_type_' . $wType) }}</option>
                        @endforeach
                    </select>
                    @error('type', 'walletCreate')<p id="err-wallet-type" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="wallet-balance" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.initial_balance') }} (Rp)</label>
                    <input id="wallet-balance" type="number" name="balance" inputmode="numeric" value="{{ old('balance', 0) }}" required
                           @error('balance', 'walletCreate') aria-invalid="true" aria-describedby="err-wallet-balance" @enderror
                           class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @error('balance', 'walletCreate')<p id="err-wallet-balance" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="wallet-color" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.category_color') }}</label>
                    <select id="wallet-color" name="color" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @foreach(array_keys(\App\Models\Category::COLOR_STYLES) as $cKey)
                            <option value="{{ $cKey }}" {{ old('color', 'blue') === $cKey ? 'selected' : '' }}>{{ ucfirst($cKey) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-5">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                        {{ __('messages.add_wallet') }}
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Two Columns: Log Income & Transfer Funds -->
    <div class="grid lg:grid-cols-2 gap-6">
        <!-- Log Real Income -->
        <section class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 space-y-5">
            <h2 class="text-lg font-bold text-[var(--text)]">{{ __('messages.log_income') }}</h2>

            <form action="{{ route('incomes.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="income-source" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.income_source') }}</label>
                        <input id="income-source" type="text" name="source" value="{{ old('source') }}" required maxlength="120"
                               placeholder="{{ __('messages.income_source_placeholder') }}"
                               @error('source', 'incomeCreate') aria-invalid="true" aria-describedby="err-income-source" @enderror
                               class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @error('source', 'incomeCreate')<p id="err-income-source" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="income-amount" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.amount') }} (Rp)</label>
                        <input id="income-amount" type="number" name="amount" inputmode="numeric" min="1" value="{{ old('amount') }}" required
                               data-rp-target="income-add-rp-hint" placeholder="0"
                               @error('amount', 'incomeCreate') aria-invalid="true" aria-describedby="err-income-amount" @enderror
                               class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        <p id="income-add-rp-hint" class="text-xs font-semibold text-[var(--success-text)] mt-1 hidden" aria-live="polite"></p>
                        @error('amount', 'incomeCreate')<p id="err-income-amount" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="income-wallet" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.nav_wallets') }}</label>
                        <select id="income-wallet" name="wallet_id" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                            @foreach($wallets as $wallet)
                                <option value="{{ $wallet->id }}">{{ $wallet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="income-date" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.income_date') }}</label>
                        <input id="income-date" type="date" name="income_date" value="{{ old('income_date', now()->format('Y-m-d')) }}" required
                               @error('income_date', 'incomeCreate') aria-invalid="true" aria-describedby="err-income-date" @enderror
                               class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @error('income_date', 'incomeCreate')<p id="err-income-date" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="income-notes" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.notes_optional') }}</label>
                    <input id="income-notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="500" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    {{ __('messages.log_income') }}
                </button>
            </form>

            <div class="pt-4 border-t border-[var(--border)] space-y-2.5">
                <h3 class="text-sm font-semibold text-[var(--text)]">{{ __('messages.income_history') }}</h3>
                @forelse($incomes as $income)
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-[var(--bg)] border border-[var(--border)]">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[var(--text)] truncate">{{ $income->source }}</p>
                            <p class="text-xs text-[var(--text-muted)]">
                                {{ $income->income_date->format('d M Y') }}
                                @if($income->wallet) &middot; {{ $income->wallet->name }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-sm font-bold text-[var(--success-text)]">+Rp {{ number_format($income->amount, 0, ',', '.') }}</span>
                            <button type="button"
                                    data-confirm-delete-url="{{ route('incomes.destroy', $income) }}"
                                    data-confirm-delete-name="{{ $income->source }}"
                                    aria-label="{{ __('messages.delete') }} {{ $income->source }}"
                                    class="p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--danger-text)]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--text-muted)] py-3 text-center">{{ __('messages.no_incomes_yet') }}</p>
                @endforelse
            </div>
        </section>

        <!-- Wallet Transfers -->
        <section class="bg-[var(--surface)] rounded-2xl border border-[var(--border)] p-5 sm:p-6 space-y-5">
            <h2 class="text-lg font-bold text-[var(--text)]">{{ __('messages.transfer_funds') }}</h2>

            <form action="{{ route('transfers.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="transfer-from" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.from_wallet') }}</label>
                        <select id="transfer-from" name="from_wallet_id" required
                                @error('from_wallet_id', 'transferCreate') aria-invalid="true" aria-describedby="err-transfer-from" @enderror
                                class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                            @foreach($wallets as $wallet)
                                <option value="{{ $wallet->id }}">{{ $wallet->name }}</option>
                            @endforeach
                        </select>
                        @error('from_wallet_id', 'transferCreate')<p id="err-transfer-from" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="transfer-to" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.to_wallet') }}</label>
                        <select id="transfer-to" name="to_wallet_id" required
                                @error('to_wallet_id', 'transferCreate') aria-invalid="true" aria-describedby="err-transfer-to" @enderror
                                class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                            @foreach($wallets as $index => $wallet)
                                <option value="{{ $wallet->id }}" {{ $index === 1 ? 'selected' : '' }}>{{ $wallet->name }}</option>
                            @endforeach
                        </select>
                        @error('to_wallet_id', 'transferCreate')<p id="err-transfer-to" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="transfer-amount" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.amount') }} (Rp)</label>
                        <input id="transfer-amount" type="number" name="amount" inputmode="numeric" min="1" required
                               data-rp-target="transfer-rp-hint" placeholder="0"
                               @error('amount', 'transferCreate') aria-invalid="true" aria-describedby="err-transfer-amount" @enderror
                               class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        <p id="transfer-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] mt-1 hidden" aria-live="polite"></p>
                        @error('amount', 'transferCreate')<p id="err-transfer-amount" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="transfer-date" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.transfer_date') }}</label>
                        <input id="transfer-date" type="date" name="transfer_date" value="{{ old('transfer_date', now()->format('Y-m-d')) }}" required
                               @error('transfer_date', 'transferCreate') aria-invalid="true" aria-describedby="err-transfer-date" @enderror
                               class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                        @error('transfer_date', 'transferCreate')<p id="err-transfer-date" class="text-xs text-[var(--danger-text)] mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="transfer-notes" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.notes_optional') }}</label>
                    <input id="transfer-notes" type="text" name="notes" maxlength="255" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                </div>
                <button type="submit" {{ $wallets->count() < 2 ? 'disabled' : '' }}
                        class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-semibold transition-colors">
                    {{ __('messages.transfer_now') }}
                </button>
            </form>

            <div class="pt-4 border-t border-[var(--border)] space-y-2.5">
                <h3 class="text-sm font-semibold text-[var(--text)]">{{ __('messages.recent_transfers') }}</h3>
                @forelse($transfers as $tr)
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-[var(--bg)] border border-[var(--border)]">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[var(--text)] truncate">
                                {{ $tr->fromWallet?->name }} &rarr; {{ $tr->toWallet?->name }}
                            </p>
                            <p class="text-xs text-[var(--text-muted)]">
                                {{ $tr->transfer_date->format('d M Y') }}@if($tr->notes) &middot; {{ $tr->notes }} @endif
                            </p>
                        </div>
                        <span class="text-sm font-bold text-[var(--accent-blue)] shrink-0">Rp {{ number_format($tr->amount, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-[var(--text-muted)] py-3 text-center">{{ __('messages.no_transfers_yet') }}</p>
                @endforelse
            </div>
        </section>
    </div>

</div>

<!-- Native Edit Wallet Dialog -->
<dialog id="edit-wallet-dialog"
        closedby="any"
        aria-labelledby="edit-wallet-title"
        class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-md w-[calc(100%-2rem)]">
    <h2 id="edit-wallet-title" class="text-lg font-bold mb-4">{{ __('messages.edit_wallet') }}</h2>
    <form id="edit-wallet-form" method="POST" action="" class="space-y-3">
        @csrf
        <div>
            <label for="edit-wallet-name" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.wallet_name') }}</label>
            <input id="edit-wallet-name" type="text" name="name" required maxlength="80" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="edit-wallet-type" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.wallet_type') }}</label>
                <select id="edit-wallet-type" name="type" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @foreach(\App\Models\Wallet::TYPES as $wType)
                        <option value="{{ $wType }}">{{ __('messages.wallet_type_' . $wType) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-wallet-color" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.category_color') }}</label>
                <select id="edit-wallet-color" name="color" class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
                    @foreach(array_keys(\App\Models\Category::COLOR_STYLES) as $cKey)
                        <option value="{{ $cKey }}">{{ ucfirst($cKey) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="edit-wallet-balance" class="block text-xs font-medium text-[var(--text-muted)] mb-1">{{ __('messages.initial_balance') }} (Rp)</label>
            <input id="edit-wallet-balance" type="number" name="balance" inputmode="numeric" required class="app-input w-full px-3 py-2.5 rounded-xl text-sm">
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('edit-wallet-dialog').close()"
                    class="px-4 py-2 rounded-xl bg-[var(--surface-muted)] text-[var(--text)] text-sm font-semibold">
                {{ __('messages.cancel') }}
            </button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
                {{ __('messages.save_changes') }}
            </button>
        </div>
    </form>
</dialog>

<!-- Native Delete Confirmation Dialog -->
<dialog id="wallet-delete-dialog"
        closedby="any"
        aria-labelledby="wallet-delete-title"
        class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-6 max-w-sm w-[calc(100%-2rem)]">
    <h2 id="wallet-delete-title" class="text-lg font-bold mb-2">{{ __('messages.delete') }}</h2>
    <p id="wallet-delete-message" class="text-sm text-[var(--text-muted)] mb-6"></p>
    <form id="wallet-delete-form" method="POST" action="" class="flex gap-3 justify-end">
        @csrf
        <button type="button" onclick="document.getElementById('wallet-delete-dialog').close()"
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
    const editDialog = document.getElementById('edit-wallet-dialog');
    const editForm = document.getElementById('edit-wallet-form');
    if (editDialog && editForm) {
        document.querySelectorAll('[data-edit-wallet-url]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                editForm.action = this.dataset.editWalletUrl;
                document.getElementById('edit-wallet-name').value = this.dataset.editWalletName || '';
                document.getElementById('edit-wallet-type').value = this.dataset.editWalletType || 'cash';
                document.getElementById('edit-wallet-balance').value = this.dataset.editWalletBalance || '0';
                document.getElementById('edit-wallet-color').value = this.dataset.editWalletColor || 'blue';
                editDialog.showModal();
            });
        });
    }

    const delDialog = document.getElementById('wallet-delete-dialog');
    const delForm = document.getElementById('wallet-delete-form');
    const delMsg = document.getElementById('wallet-delete-message');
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

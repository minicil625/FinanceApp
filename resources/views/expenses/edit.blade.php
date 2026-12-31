@extends('layouts.app')
@section('title', __('messages.edit_expense_title'))

@section('content')

<div class="max-w-2xl mx-auto">

    <!-- Header -->
    <div class="mb-6">
        <a href="{{ route('expenses.index') }}"
           class="inline-flex items-center gap-2 text-[var(--text-muted)] hover:text-[var(--text)] font-medium text-sm group mb-3">
            <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>{{ __('messages.back_to_expenses') }}</span>
        </a>

        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--text)]">
            {{ __('messages.edit_expense_title') }}
        </h1>
        <p class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.update_expense_details') }}</p>
    </div>

    <!-- Form Card -->
    <div class="bg-[var(--surface)] rounded-2xl shadow-lg border border-[var(--border)] overflow-hidden">

        <!-- Form Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 p-5 text-white">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-semibold">{{ __('messages.edit_expense') }}</h2>
                    <p class="text-blue-100 text-xs sm:text-sm">{{ __('messages.modify_expense_info') }}</p>
                </div>
            </div>
        </div>

        <!-- Form -->
        <form action="{{ route('expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-7 space-y-5">
            @csrf

            <input type="hidden" name="temp_receipt_path" id="edit_temp_receipt_path">

            <!-- Title Field -->
            <div class="space-y-1.5">
                <label for="title" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_title') }}
                </label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="{{ old('title', $expense->title) }}"
                    required
                    placeholder="{{ __('messages.title_placeholder') }}"
                    @error('title') aria-invalid="true" aria-describedby="err-title" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('title')
                    <p id="err-title" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Details Field -->
            <div class="space-y-1.5">
                <label for="details" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.details') }}
                    <span class="text-[var(--text-muted)] font-normal text-xs">({{ __('messages.optional') }})</span>
                </label>
                <textarea
                    id="details"
                    name="details"
                    rows="3"
                    placeholder="{{ __('messages.details_placeholder') }}"
                    @error('details') aria-invalid="true" aria-describedby="err-details" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm resize-none"
                >{{ old('details', $expense->details) }}</textarea>
                @error('details')
                    <p id="err-details" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Category Field -->
            <div class="space-y-1.5">
                <label for="category_id" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.category') }}
                </label>
                @php
                    $selectedCatId = old('category_id', $expense->category_id ?? $categories->firstWhere('slug', $expense->category)?->id);
                @endphp
                <select
                    id="category_id"
                    name="category_id"
                    required
                    @error('category_id') aria-invalid="true" aria-describedby="err-category" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.select_category') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"
                                data-slug="{{ $cat->slug }}"
                                {{ (string) $selectedCatId === (string) $cat->id ? 'selected' : '' }}>
                            {{ $cat->displayName() }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p id="err-category" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Wallet Field (Optional) -->
            <div class="space-y-1.5">
                <label for="wallet_id" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.wallet_optional') }}
                </label>
                <select
                    id="wallet_id"
                    name="wallet_id"
                    @error('wallet_id') aria-invalid="true" aria-describedby="err-wallet" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.no_wallet_linked') }}</option>
                    @foreach($wallets as $wallet)
                        <option value="{{ $wallet->id }}" {{ (string) old('wallet_id', $expense->wallet_id) === (string) $wallet->id ? 'selected' : '' }}>
                            {{ $wallet->name }} (Rp {{ number_format($wallet->balance, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
                @error('wallet_id')
                    <p id="err-wallet" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Amount Field -->
            <div class="space-y-1.5">
                <label for="amount" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_amount') }}
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <span class="text-[var(--text-muted)] text-sm font-semibold">Rp</span>
                    </div>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        inputmode="numeric"
                        value="{{ old('amount', $expense->amount) }}"
                        required
                        min="0"
                        placeholder="0"
                        data-rp-target="edit-amount-rp-hint"
                        @error('amount') aria-invalid="true" aria-describedby="err-amount" @enderror
                        class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                    >
                </div>
                <p id="edit-amount-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] hidden" aria-live="polite"></p>
                @error('amount')
                    <p id="err-amount" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Expense Date Field -->
            <div class="space-y-1.5">
                <label for="expense_date" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_date') }}
                </label>
                <input
                    type="datetime-local"
                    id="expense_date"
                    name="expense_date"
                    required
                    value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                    @error('expense_date') aria-invalid="true" aria-describedby="err-date" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('expense_date')
                    <p id="err-date" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Current Receipt Display + Removal Checkbox -->
            @if ($expense->receipt)
                @php
                    $isCurrentPdf = str_ends_with(strtolower($expense->receipt), '.pdf');
                @endphp
                <div class="bg-blue-500/10 border border-blue-500/25 rounded-xl p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[var(--text)]">{{ __('messages.current_receipt') }}</p>
                                <p class="text-xs text-[var(--text-muted)]">{{ __('messages.click_view_receipt') }}</p>
                            </div>
                        </div>
                        <button type="button"
                                onclick="document.getElementById('edit-receipt-lightbox').showModal()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 text-white text-xs sm:text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                            <span>{{ __('messages.receipt_preview') }}</span>
                        </button>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm text-[var(--danger-text)] font-medium cursor-pointer pt-2 border-t border-blue-500/20 w-full">
                        <input type="checkbox" name="remove_receipt" value="1" class="w-4 h-4 rounded accent-red-600">
                        <span>{{ __('messages.remove_receipt') }}</span>
                    </label>
                </div>

                <dialog id="edit-receipt-lightbox"
                        closedby="any"
                        aria-labelledby="edit-lightbox-title"
                        class="rounded-2xl bg-[var(--surface)] text-[var(--text)] border border-[var(--border)] shadow-2xl p-0 max-w-2xl w-[calc(100%-2rem)] overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-[var(--border)]">
                        <h2 id="edit-lightbox-title" class="text-sm sm:text-base font-bold truncate">{{ $expense->title }}</h2>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('expenses.receipt', $expense->id) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="text-xs font-semibold text-[var(--accent-blue)] hover:underline">
                                {{ __('messages.open_full_receipt') }}
                            </a>
                            <button type="button"
                                    onclick="document.getElementById('edit-receipt-lightbox').close()"
                                    aria-label="{{ __('messages.close') }}"
                                    class="p-1.5 rounded-lg bg-[var(--surface-muted)] text-[var(--text)] hover:opacity-80">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="p-4 bg-[var(--bg)] flex items-center justify-center max-h-[75vh] overflow-auto">
                        @if($isCurrentPdf)
                            <iframe src="{{ route('expenses.receipt', $expense->id) }}" title="{{ __('messages.receipt_preview') }}" class="w-full h-[68vh] rounded-xl border border-[var(--border)]"></iframe>
                        @else
                            <img src="{{ route('expenses.receipt', $expense->id) }}" alt="{{ $expense->title }}" class="max-w-full max-h-[68vh] rounded-xl object-contain">
                        @endif
                    </div>
                </dialog>
            @endif

            <!-- Receipt Upload with Optional AI Re-Scan -->
            <div class="space-y-2">
                <label for="receipt" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_receipt_optional') }}
                </label>

                <div class="bg-purple-500/10 border border-purple-500/25 rounded-xl p-3 text-xs sm:text-sm text-[var(--text)]">
                    <strong class="font-semibold text-[var(--accent-purple)]">{{ __('messages.ai_powered') }}</strong> {{ __('messages.ai_receipt_banner') }}
                </div>

                <div class="relative border-2 border-dashed border-[var(--border)] rounded-xl p-6 hover:border-blue-500 transition-colors bg-[var(--bg)]">
                    <input
                        type="file"
                        name="receipt"
                        id="receipt"
                        accept="image/*,.pdf"
                        @error('receipt') aria-invalid="true" aria-describedby="err-receipt" @enderror
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        onchange="handleEditReceiptUpload(this)"
                    >
                    <div class="text-center" id="edit-upload-content">
                        <svg class="w-10 h-10 mx-auto text-[var(--text-muted)] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        <p class="text-sm font-medium text-[var(--text)] mb-1">
                            <span class="text-[var(--accent-blue)]">{{ __('messages.click_to_upload') }}</span> {{ __('messages.or_drag_drop') }}
                        </p>
                        <p class="text-xs text-[var(--text-muted)]">{{ __('messages.file_types') }}</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1">{{ __('messages.upload_new_replace') }}</p>
                    </div>
                    <div class="text-center hidden" id="edit-processing" role="status" aria-live="polite">
                        <div class="inline-block animate-spin rounded-full h-9 w-9 border-b-2 border-blue-500 mb-2"></div>
                        <p class="text-sm font-medium text-[var(--text)]">🤖 {{ __('messages.ai_analyzing') }}</p>
                    </div>
                    <div class="text-center hidden" id="edit-success" role="status" aria-live="polite">
                        <p class="text-sm font-medium text-[var(--success-text)]">✨ {{ __('messages.ai_analyzed_success') }}</p>
                        <p id="edit-file-name" class="text-xs text-[var(--text-muted)] mt-1"></p>
                    </div>
                </div>
                @error('receipt')
                    <p id="err-receipt" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
                <div id="edit-parse-error" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-3" role="alert">
                    <p id="edit-parse-error-msg" class="text-sm text-[var(--danger-text)]"></p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 pt-2">
                <button
                    type="submit"
                    class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md inline-flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>{{ __('messages.update') }}</span>
                </button>

                <a href="{{ route('expenses.index') }}"
                   class="px-6 py-3.5 bg-[var(--surface-muted)] text-[var(--text)] rounded-xl font-semibold hover:opacity-85 transition-opacity inline-flex items-center justify-center text-sm">
                    {{ __('messages.cancel') }}
                </a>
            </div>

        </form>
    </div>

    <!-- Info Card -->
    <div class="mt-5 bg-amber-500/10 border border-amber-500/25 rounded-2xl p-5">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 bg-amber-600 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <h3 class="font-semibold text-[var(--text)] text-sm mb-1">⚠️ {{ __('messages.note') }}</h3>
                <p class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.changes_saved_immediately') }}</p>
            </div>
        </div>
    </div>

</div>

<script>
async function handleEditReceiptUpload(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    document.getElementById('edit-upload-content').classList.add('hidden');
    document.getElementById('edit-success').classList.add('hidden');
    document.getElementById('edit-processing').classList.remove('hidden');
    document.getElementById('edit-parse-error').classList.add('hidden');

    const formData = new FormData();
    formData.append('receipt', file);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const res = await fetch('{{ route("expenses.parseReceipt") }}', {
            method: 'POST',
            body: formData,
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        });
        const result = await res.json();
        document.getElementById('edit-processing').classList.add('hidden');

        if (result.success) {
            if (result.data.title) document.getElementById('title').value = result.data.title;
            if (result.data.category_id) {
                document.getElementById('category_id').value = String(result.data.category_id);
            } else if (result.data.category) {
                const opt = document.querySelector('#category_id option[data-slug="' + result.data.category + '"]');
                if (opt) document.getElementById('category_id').value = opt.value;
            }
            if (result.data.amount) {
                const amt = document.getElementById('amount');
                amt.value = result.data.amount;
                amt.dispatchEvent(new Event('input'));
            }
            if (result.data.details) {
                const detailsEl = document.getElementById('details');
                if (detailsEl) detailsEl.value = result.data.details;
            }
            if (result.data.expense_date) {
                const dateEl = document.getElementById('expense_date');
                if (dateEl) dateEl.value = result.data.expense_date + 'T12:00';
            }
            if (result.temp_path) document.getElementById('edit_temp_receipt_path').value = result.temp_path;
            document.getElementById('edit-file-name').textContent = file.name;
            document.getElementById('edit-success').classList.remove('hidden');
        } else {
            document.getElementById('edit-upload-content').classList.remove('hidden');
            document.getElementById('edit-parse-error-msg').textContent = result.message || @json(__('messages.ai_parse_failed'));
            document.getElementById('edit-parse-error').classList.remove('hidden');
        }
    } catch (e) {
        document.getElementById('edit-processing').classList.add('hidden');
        document.getElementById('edit-upload-content').classList.remove('hidden');
        document.getElementById('edit-parse-error-msg').textContent = @json(__('messages.ai_network_error'));
        document.getElementById('edit-parse-error').classList.remove('hidden');
    }
}
</script>

@endsection
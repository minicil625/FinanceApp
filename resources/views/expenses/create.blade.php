@extends('layouts.app')
@section('title', __('messages.add_expense'))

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
            {{ __('messages.add_expense') }}
        </h1>
        <p class="text-sm text-[var(--text-muted)] mt-1">{{ __('messages.fill_expense_details') }}</p>
    </div>

    <!-- Form Card -->
    <div class="bg-[var(--surface)] rounded-2xl shadow-lg border border-[var(--border)] overflow-hidden">

        <!-- Form Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 p-5 text-white">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-semibold">{{ __('messages.new_expense') }}</h2>
                    <p class="text-blue-100 text-xs sm:text-sm">{{ __('messages.add_transaction_budget') }}</p>
                </div>
            </div>
        </div>

        <!-- Form -->
        <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-7 space-y-5" id="expense-form">
            @csrf

            <input type="hidden" name="temp_receipt_path" id="temp_receipt_path">

            <!-- Receipt Upload -->
            <div class="space-y-2">
                <label for="receipt" class="flex items-center gap-2 text-sm font-semibold text-[var(--text)]">
                    <svg class="w-4 h-4 text-[var(--text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                    </svg>
                    <span>{{ __('messages.receipt') }}</span>
                    <span class="text-[var(--text-muted)] font-normal text-xs">({{ __('messages.optional') }})</span>
                </label>

                <!-- AI Badge -->
                <div class="bg-purple-500/10 border border-purple-500/25 rounded-xl p-3">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 bg-gradient-to-r from-purple-600 to-blue-600 rounded-md flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <p class="text-xs sm:text-sm text-[var(--text)]">
                            <strong class="font-semibold text-[var(--accent-purple)]">{{ __('messages.ai_powered') }}</strong> {{ __('messages.ai_receipt_banner') }}
                        </p>
                    </div>
                </div>

                <!-- Custom File Upload -->
                <div class="relative border-2 border-dashed border-[var(--border)] rounded-xl p-6 hover:border-blue-500 transition-colors bg-[var(--bg)]" id="upload-area">
                    <input
                        type="file"
                        name="receipt"
                        id="receipt"
                        accept="image/*,.pdf"
                        @error('receipt') aria-invalid="true" aria-describedby="err-receipt" @enderror
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        onchange="handleReceiptUpload(this)"
                    >
                    <div class="text-center" id="upload-content">
                        <svg class="w-10 h-10 mx-auto text-[var(--text-muted)] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        <p class="text-sm font-medium text-[var(--text)] mb-1">
                            <span class="text-[var(--accent-blue)]">{{ __('messages.click_to_upload') }}</span> {{ __('messages.or_drag_drop') }}
                        </p>
                        <p class="text-xs text-[var(--text-muted)]">{{ __('messages.file_types') }}</p>
                        <p id="file-name" class="text-sm text-[var(--accent-blue)] font-medium mt-2 hidden"></p>
                    </div>

                    <!-- Processing Indicator -->
                    <div class="text-center hidden" id="processing-indicator" role="status" aria-live="polite">
                        <div class="inline-block animate-spin rounded-full h-10 w-10 border-b-2 border-blue-500 mb-2"></div>
                        <p class="text-sm font-medium text-[var(--text)]">🤖 {{ __('messages.ai_analyzing') }}</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1">{{ __('messages.ai_analyzing_wait') }}</p>
                    </div>

                    <!-- Success Indicator -->
                    <div class="text-center hidden" id="success-indicator" role="status" aria-live="polite">
                        <div class="w-10 h-10 mx-auto bg-emerald-500/15 rounded-full flex items-center justify-center mb-2">
                            <svg class="w-5 h-5 text-[var(--success-text)]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-[var(--success-text)]">✨ {{ __('messages.ai_analyzed_success') }}</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1" id="uploaded-file-name"></p>
                        <button type="button" onclick="resetUpload()" class="relative z-10 text-xs text-[var(--accent-blue)] hover:underline mt-2 px-2 py-1">
                            {{ __('messages.ai_upload_different') }}
                        </button>
                    </div>
                </div>
                @error('receipt')
                    <p id="err-receipt" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror

                <!-- Error Display -->
                <div id="parse-error" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-3 mt-2" role="alert">
                    <p class="text-sm text-[var(--danger-text)]" id="parse-error-message"></p>
                </div>
            </div>

            <!-- Title Field -->
            <div class="space-y-1.5">
                <label for="title" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.title') }}
                </label>
                <input
                    type="text"
                    name="title"
                    id="title"
                    required
                    value="{{ old('title') }}"
                    placeholder="{{ __('messages.title_placeholder') }}"
                    @error('title') aria-invalid="true" aria-describedby="err-title" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('title')
                    <p id="err-title" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Category Field -->
            <div class="space-y-1.5">
                <label for="category_id" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.category') }}
                </label>
                <select
                    name="category_id"
                    id="category_id"
                    required
                    @error('category_id') aria-invalid="true" aria-describedby="err-category" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.select_category') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"
                                data-slug="{{ $cat->slug }}"
                                {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>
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
                    name="wallet_id"
                    id="wallet_id"
                    @error('wallet_id') aria-invalid="true" aria-describedby="err-wallet" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.no_wallet_linked') }}</option>
                    @foreach($wallets as $wallet)
                        <option value="{{ $wallet->id }}" {{ (string) old('wallet_id') === (string) $wallet->id ? 'selected' : '' }}>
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
                    {{ __('messages.amount') }}
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <span class="text-[var(--text-muted)] text-sm font-semibold">Rp</span>
                    </div>
                    <input
                        type="number"
                        name="amount"
                        id="amount"
                        inputmode="numeric"
                        required
                        min="0"
                        value="{{ old('amount') }}"
                        placeholder="0"
                        data-rp-target="amount-rp-hint"
                        @error('amount') aria-invalid="true" aria-describedby="err-amount" @enderror
                        class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                    >
                </div>
                <p id="amount-rp-hint" class="text-xs font-semibold text-[var(--accent-blue)] hidden" aria-live="polite"></p>
                @error('amount')
                    <p id="err-amount" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Details Field -->
            <div class="space-y-1.5">
                <label for="details" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.details') }}
                    <span class="text-[var(--text-muted)] font-normal text-xs">({{ __('messages.optional') }})</span>
                </label>
                <textarea
                    name="details"
                    id="details"
                    rows="3"
                    placeholder="{{ __('messages.details_placeholder') }}"
                    @error('details') aria-invalid="true" aria-describedby="err-details" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm resize-none"
                >{{ old('details') }}</textarea>
                @error('details')
                    <p id="err-details" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Expense Date Field -->
            <div class="space-y-1.5">
                <label for="expense_date" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_date') }}
                </label>
                <input
                    type="datetime-local"
                    name="expense_date"
                    id="expense_date"
                    required
                    value="{{ old('expense_date', now()->format('Y-m-d\TH:i')) }}"
                    @error('expense_date') aria-invalid="true" aria-describedby="err-date" @enderror
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('expense_date')
                    <p id="err-date" class="text-[var(--danger-text)] text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 pt-2">
                <button
                    type="submit"
                    id="submit-btn"
                    class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md inline-flex items-center justify-center gap-2">
                    <span id="submit-btn-idle" class="inline-flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>{{ __('messages.save') }}</span>
                    </span>
                    <span id="submit-btn-loading" class="hidden items-center gap-2">
                        <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>{{ __('messages.saving') }}</span>
                    </span>
                </button>

                <a href="{{ route('expenses.index') }}"
                   class="px-6 py-3.5 bg-[var(--surface-muted)] text-[var(--text)] rounded-xl font-semibold hover:opacity-85 transition-opacity inline-flex items-center justify-center text-sm">
                    {{ __('messages.cancel') }}
                </a>
            </div>

        </form>
    </div>

    <!-- Help Card -->
    <div class="mt-5 bg-blue-500/10 border border-blue-500/25 rounded-2xl p-5">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 bg-blue-600 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <h3 class="font-semibold text-[var(--text)] text-sm mb-1">💡 {{ __('messages.quick_tip') }}</h3>
                <p class="text-xs sm:text-sm text-[var(--text-muted)]">{{ __('messages.quick_tip_ai') }}</p>
            </div>
        </div>
    </div>

</div>

<script>
let currentFile = null;
const aiParseFailedText = @json(__('messages.ai_parse_failed'));
const aiNetworkErrorText = @json(__('messages.ai_network_error'));
const savingText = @json(__('messages.saving'));

async function handleReceiptUpload(input) {
    if (!input.files || !input.files[0]) return;

    currentFile = input.files[0];
    const fileName = currentFile.name;

    showProcessingState();

    const formData = new FormData();
    formData.append('receipt', currentFile);
    formData.append('_token', '{{ csrf_token() }}');

    try {
        const response = await fetch('{{ route("expenses.parseReceipt") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        const result = await response.json();

        if (result.success) {
            if (result.data.title) {
                document.getElementById('title').value = result.data.title;
            }
            if (result.data.category_id) {
                document.getElementById('category_id').value = String(result.data.category_id);
            } else if (result.data.category) {
                const opt = document.querySelector('#category_id option[data-slug="' + result.data.category + '"]');
                if (opt) document.getElementById('category_id').value = opt.value;
            }
            if (result.data.amount) {
                const amtInput = document.getElementById('amount');
                amtInput.value = result.data.amount;
                amtInput.dispatchEvent(new Event('input'));
            }
            if (result.data.details) {
                const detailsEl = document.getElementById('details');
                if (detailsEl && !detailsEl.value.trim()) {
                    detailsEl.value = result.data.details;
                }
            }
            if (result.data.expense_date) {
                const dateEl = document.getElementById('expense_date');
                if (dateEl) {
                    dateEl.value = result.data.expense_date + 'T12:00';
                }
            }
            if (result.temp_path) {
                document.getElementById('temp_receipt_path').value = result.temp_path;
            }

            showSuccessState(fileName);
            document.getElementById('parse-error').classList.add('hidden');
        } else {
            showErrorState(result.message || aiParseFailedText);
            showUploadState();
        }
    } catch (error) {
        showErrorState(aiNetworkErrorText);
        showUploadState();
    }
}

function showProcessingState() {
    document.getElementById('upload-content').classList.add('hidden');
    document.getElementById('processing-indicator').classList.remove('hidden');
    document.getElementById('success-indicator').classList.add('hidden');
}

function showSuccessState(fileName) {
    document.getElementById('upload-content').classList.add('hidden');
    document.getElementById('processing-indicator').classList.add('hidden');
    document.getElementById('success-indicator').classList.remove('hidden');
    document.getElementById('uploaded-file-name').textContent = fileName;
}

function showUploadState() {
    document.getElementById('upload-content').classList.remove('hidden');
    document.getElementById('processing-indicator').classList.add('hidden');
    document.getElementById('success-indicator').classList.add('hidden');
}

function showErrorState(message) {
    const errorDiv = document.getElementById('parse-error');
    const errorMessage = document.getElementById('parse-error-message');
    errorMessage.textContent = message;
    errorDiv.classList.remove('hidden');
}

function resetUpload() {
    document.getElementById('receipt').value = '';
    document.getElementById('temp_receipt_path').value = '';
    currentFile = null;
    showUploadState();
    document.getElementById('title').value = '';
    document.getElementById('category_id').value = '';
    const amtInput = document.getElementById('amount');
    amtInput.value = '';
    amtInput.dispatchEvent(new Event('input'));
}

document.getElementById('expense-form').addEventListener('submit', function() {
    const submitBtn = document.getElementById('submit-btn');
    const idle = document.getElementById('submit-btn-idle');
    const loading = document.getElementById('submit-btn-loading');
    submitBtn.disabled = true;
    if (idle) idle.classList.add('hidden');
    if (loading) {
        loading.classList.remove('hidden');
        loading.classList.add('inline-flex');
    }
});
</script>

@endsection
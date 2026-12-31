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
                            <strong class="font-semibold text-purple-500">AI-Powered:</strong> Upload a receipt and we'll automatically extract the details!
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
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        onchange="handleReceiptUpload(this)"
                    >
                    <div class="text-center" id="upload-content">
                        <svg class="w-10 h-10 mx-auto text-[var(--text-muted)] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        <p class="text-sm font-medium text-[var(--text)] mb-1">
                            <span class="text-blue-500">{{ __('messages.click_to_upload') }}</span> {{ __('messages.or_drag_drop') }}
                        </p>
                        <p class="text-xs text-[var(--text-muted)]">{{ __('messages.file_types') }}</p>
                        <p id="file-name" class="text-sm text-blue-500 font-medium mt-2 hidden"></p>
                    </div>

                    <!-- Processing Indicator -->
                    <div class="text-center hidden" id="processing-indicator">
                        <div class="inline-block animate-spin rounded-full h-10 w-10 border-b-2 border-blue-500 mb-2"></div>
                        <p class="text-sm font-medium text-[var(--text)]">🤖 AI is analyzing your receipt...</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1">This may take a few seconds</p>
                    </div>

                    <!-- Success Indicator -->
                    <div class="text-center hidden" id="success-indicator">
                        <div class="w-10 h-10 mx-auto bg-emerald-500/15 rounded-full flex items-center justify-center mb-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-emerald-500">✨ Receipt analyzed successfully!</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1" id="uploaded-file-name"></p>
                        <button type="button" onclick="resetUpload()" class="relative z-10 text-xs text-blue-500 hover:underline mt-2 px-2 py-1">
                            Upload different receipt
                        </button>
                    </div>
                </div>
                @error('receipt')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror

                <!-- Error Display -->
                <div id="parse-error" class="hidden bg-red-500/10 border border-red-500/30 rounded-xl p-3 mt-2">
                    <p class="text-sm text-red-500" id="parse-error-message"></p>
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
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('title')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Category Field -->
            <div class="space-y-1.5">
                <label for="category" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.category') }}
                </label>
                <select
                    name="category"
                    id="category"
                    required
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.select_category') }}</option>
                    <option value="transportation" {{ old('category') === 'transportation' ? 'selected' : '' }}>{{ __('messages.category_transportation') }}</option>
                    <option value="food" {{ old('category') === 'food' ? 'selected' : '' }}>{{ __('messages.category_food') }}</option>
                    <option value="home_utilities" {{ old('category') === 'home_utilities' ? 'selected' : '' }}>{{ __('messages.category_home_utilities') }}</option>
                    <option value="entertainment" {{ old('category') === 'entertainment' ? 'selected' : '' }}>{{ __('messages.category_entertainment') }}</option>
                </select>
                @error('category')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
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
                        required
                        min="0"
                        value="{{ old('amount') }}"
                        placeholder="0"
                        class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                    >
                </div>
                @error('amount')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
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
                    class="app-input w-full px-4 py-3 rounded-xl text-sm resize-none"
                >{{ old('details') }}</textarea>
                @error('details')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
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
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('expense_date')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 pt-2">
                <button
                    type="submit"
                    id="submit-btn"
                    class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-3.5 rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition-colors shadow-md inline-flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>{{ __('messages.save') }}</span>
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
                <p class="text-xs sm:text-sm text-[var(--text-muted)]">Upload a receipt image and our AI will automatically fill in the title, category, and amount. You can then review and adjust before saving!</p>
            </div>
        </div>
    </div>

</div>

<script>
let currentFile = null;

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
            if (result.data.category) {
                document.getElementById('category').value = result.data.category;
            }
            if (result.data.amount) {
                document.getElementById('amount').value = result.data.amount;
            }
            if (result.temp_path) {
                document.getElementById('temp_receipt_path').value = result.temp_path;
            }

            showSuccessState(fileName);
            document.getElementById('parse-error').classList.add('hidden');
        } else {
            showErrorState(result.message || 'Failed to parse receipt');
            showUploadState();
        }
    } catch (error) {
        console.error('Upload error:', error);
        showErrorState('Network error. Please try again.');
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
    document.getElementById('category').value = '';
    document.getElementById('amount').value = '';
}

document.getElementById('expense-form').addEventListener('submit', function() {
    const submitBtn = document.getElementById('submit-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><span class="ml-2">Saving...</span>';
});
</script>

@endsection
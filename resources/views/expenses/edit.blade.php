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
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('title')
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
                    id="details"
                    name="details"
                    rows="3"
                    placeholder="{{ __('messages.details_placeholder') }}"
                    class="app-input w-full px-4 py-3 rounded-xl text-sm resize-none"
                >{{ old('details', $expense->details) }}</textarea>
                @error('details')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Category Field -->
            <div class="space-y-1.5">
                <label for="category" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.category') }}
                </label>
                <select
                    id="category"
                    name="category"
                    required
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                    <option value="">{{ __('messages.select_category') }}</option>
                    <option value="transportation" {{ old('category', $expense->category) === 'transportation' ? 'selected' : '' }}>{{ __('messages.category_transportation') }}</option>
                    <option value="food" {{ old('category', $expense->category) === 'food' ? 'selected' : '' }}>{{ __('messages.category_food') }}</option>
                    <option value="home_utilities" {{ old('category', $expense->category) === 'home_utilities' ? 'selected' : '' }}>{{ __('messages.category_home_utilities') }}</option>
                    <option value="entertainment" {{ old('category', $expense->category) === 'entertainment' ? 'selected' : '' }}>{{ __('messages.category_entertainment') }}</option>
                </select>
                @error('category')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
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
                        value="{{ old('amount', $expense->amount) }}"
                        required
                        min="0"
                        placeholder="0"
                        class="app-input w-full pl-12 pr-4 py-3 rounded-xl text-sm"
                    >
                </div>
                @error('amount')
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
                    id="expense_date"
                    name="expense_date"
                    required
                    value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                    class="app-input w-full px-4 py-3 rounded-xl text-sm"
                >
                @error('expense_date')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror
            </div>

            <!-- Current Receipt Display -->
            @if ($expense->receipt)
                <div class="bg-blue-500/10 border border-blue-500/25 rounded-xl p-4">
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
                        <a href="{{ route('expenses.receipt', $expense->id) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 text-white text-xs sm:text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                            <span>{{ __('messages.view_receipt') }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            @endif

            <!-- Receipt Upload -->
            <div class="space-y-1.5">
                <label for="receipt" class="block text-sm font-semibold text-[var(--text)]">
                    {{ __('messages.expense_receipt_optional') }}
                </label>

                <div class="relative border-2 border-dashed border-[var(--border)] rounded-xl p-6 hover:border-blue-500 transition-colors bg-[var(--bg)]">
                    <input
                        type="file"
                        name="receipt"
                        id="receipt"
                        accept="image/*,.pdf"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        onchange="updateFileName(this)"
                    >
                    <div class="text-center">
                        <svg class="w-10 h-10 mx-auto text-[var(--text-muted)] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        <p class="text-sm font-medium text-[var(--text)] mb-1">
                            <span class="text-blue-500">{{ __('messages.click_to_upload') }}</span> {{ __('messages.or_drag_drop') }}
                        </p>
                        <p class="text-xs text-[var(--text-muted)]">{{ __('messages.file_types') }}</p>
                        <p class="text-xs text-[var(--text-muted)] mt-1">{{ __('messages.upload_new_replace') }}</p>
                        <p id="file-name" class="text-sm text-blue-500 font-medium mt-2 hidden"></p>
                    </div>
                </div>
                @error('receipt')
                    <p class="text-red-500 text-sm">{{ $message }}</p>
                @enderror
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
function updateFileName(input) {
    const fileName = document.getElementById('file-name');
    if (input.files && input.files[0]) {
        fileName.textContent = '📎 ' + input.files[0].name;
        fileName.classList.remove('hidden');
    }
}
</script>

@endsection
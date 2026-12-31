<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.monthly_report_title') }} — {{ __('messages.month_' . $month) }} {{ $year }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #0f172a !important; }
        }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased p-4 sm:p-8 max-w-4xl mx-auto">

    <div class="no-print flex flex-wrap items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-200">
        <a href="{{ route('expenses.index', ['month' => $month, 'year' => $year]) }}"
           class="text-sm font-semibold text-blue-600 hover:underline">
            &larr; {{ __('messages.back_to_expenses') }}
        </a>
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
            {{ __('messages.print_now') }}
        </button>
    </div>

    <header class="mb-6 pb-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end justify-between gap-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">{{ __('messages.app_name') }}</p>
            <h1 class="text-2xl font-bold">{{ __('messages.monthly_report_title') }}</h1>
            <p class="text-sm text-slate-600">{{ __('messages.month_' . $month) }} {{ $year }} &middot; {{ $user->name }}</p>
        </div>
        <p class="text-xs text-slate-500">{{ __('messages.generated_on') }}: {{ now()->format('d M Y H:i') }}</p>
    </header>

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="p-4 rounded-xl border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('messages.total_budget') }}</p>
            <p class="text-xl font-bold text-slate-900">Rp {{ number_format($totalBudget, 0, ',', '.') }}</p>
        </div>
        <div class="p-4 rounded-xl border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('messages.total_spent') }}</p>
            <p class="text-xl font-bold text-blue-600">Rp {{ number_format($totalSpent, 0, ',', '.') }}</p>
        </div>
        <div class="p-4 rounded-xl border border-slate-200">
            <p class="text-xs text-slate-500">{{ __('messages.logged_income') }}</p>
            <p class="text-xl font-bold text-emerald-600">Rp {{ number_format($monthlyIncomeLogged, 0, ',', '.') }}</p>
        </div>
    </section>

    <section class="mb-6">
        <h2 class="text-base font-bold mb-3">{{ __('messages.category_budgets') }}</h2>
        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('messages.category') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('messages.budget') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('messages.spent') }}</th>
                        <th class="px-4 py-2.5 text-right">%</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($categorySummary as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $row['category']->displayName() }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format($row['budget'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp {{ number_format($row['spent'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $row['percentage'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section>
        <h2 class="text-base font-bold mb-3">{{ __('messages.my_expenses') }} ({{ $expenses->count() }})</h2>
        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('messages.date') }}</th>
                        <th class="px-4 py-2.5">{{ __('messages.title') }}</th>
                        <th class="px-4 py-2.5">{{ __('messages.category') }}</th>
                        <th class="px-4 py-2.5">{{ __('messages.nav_wallets') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('messages.amount') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($expenses as $expense)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $expense->expense_date->format('d M Y') }}</td>
                            <td class="px-4 py-2.5">
                                <span class="font-medium">{{ $expense->title }}</span>
                                @if($expense->details)
                                    <span class="block text-xs text-slate-500">{{ $expense->details }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5">{{ $expense->categoryModel?->displayName() ?? ucfirst($expense->category) }}</td>
                            <td class="px-4 py-2.5">{{ $expense->wallet?->name ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('messages.no_expenses_found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</body>
</html>

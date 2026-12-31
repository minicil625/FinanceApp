<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\FinancialInsightService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        $now = now();
        $currentKey = $now->format('Y-m');
        $prevKey = $now->copy()->startOfMonth()->subMonth()->format('Y-m');
        $startOfWindow = $now->copy()->startOfMonth()->subMonths(5);
        $endOfWindow = $now->copy()->endOfMonth();

        // Build 6-month slots
        $monthKeys = [];
        $labels = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->startOfMonth()->subMonths($i);
            $monthKeys[] = $date->format('Y-m');
            $labels[] = $date->format('M Y');
        }

        $categoriesById = $categories->keyBy('id');
        $categoriesBySlug = $categories->keyBy('slug');

        $bucketTotals = [];
        foreach ($monthKeys as $key) {
            foreach ($categories as $cat) {
                $bucketTotals[$key][$cat->id] = 0;
            }
        }

        // Single range query covers current-month totals, MoM comparison, and the 6-month trend chart
        $windowExpenses = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$startOfWindow, $endOfWindow])
            ->get(['category_id', 'category', 'amount', 'expense_date']);

        foreach ($windowExpenses as $exp) {
            if (!$exp->expense_date) {
                continue;
            }
            $ym = $exp->expense_date->format('Y-m');
            if (!isset($bucketTotals[$ym])) {
                continue;
            }

            $catId = $exp->category_id && $categoriesById->has($exp->category_id)
                ? $exp->category_id
                : ($categoriesBySlug->get($exp->category)?->id);

            if ($catId && isset($bucketTotals[$ym][$catId])) {
                $bucketTotals[$ym][$catId] += (int) $exp->amount;
            }
        }

        $totalBudget = $user->getTotalBudget();
        $savings = $user->income * $user->savings_percentage / 100;
        $currentMonthTotals = $bucketTotals[$currentKey];
        $prevMonthTotals = $bucketTotals[$prevKey] ?? [];
        $totalSpent = array_sum($currentMonthTotals);
        $prevMonthSpent = array_sum($prevMonthTotals);
        $remainingBudget = $totalBudget - $totalSpent;

        // Month-over-Month (MoM) spending delta %
        $momDeltaPercent = $prevMonthSpent > 0
            ? round((($totalSpent - $prevMonthSpent) / $prevMonthSpent) * 100, 1)
            : null;

        $categorySpending = [];
        $chartSeries = [];

        foreach ($categories as $cat) {
            $spent = $currentMonthTotals[$cat->id] ?? 0;
            $prevCatSpent = $prevMonthTotals[$cat->id] ?? 0;
            $budget = $totalBudget * ($cat->budget_percentage / 100);
            $style = $cat->style();

            $categorySpending[$cat->id] = [
                'category' => $cat,
                'spent' => $spent,
                'prev_spent' => $prevCatSpent,
                'mom_delta' => $prevCatSpent > 0 ? round((($spent - $prevCatSpent) / $prevCatSpent) * 100, 1) : null,
                'budget' => $budget,
                'remaining' => $budget - $spent,
                'percentage' => $budget > 0 ? ($spent / $budget) * 100 : 0,
            ];

            $seriesData = [];
            foreach ($monthKeys as $key) {
                $seriesData[] = $bucketTotals[$key][$cat->id] ?? 0;
            }

            $chartSeries[] = [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'label' => $cat->displayName(),
                'stroke' => $style['hex'],
                'dot' => $style['dot'],
                'data' => $seriesData,
            ];
        }

        $recentExpenses = Expense::with(['categoryModel', 'wallet'])
            ->where('user_id', $user->id)
            ->orderBy('expense_date', 'desc')
            ->take(5)
            ->get();

        // Phase 4 Dashboard widgets: Wallets net balance, logged real income, upcoming bills, savings goals
        $totalWalletBalance = (int) $wallets->sum('balance');
        $monthlyIncomeLogged = (int) $user->incomes()->forMonth($now->month, $now->year)->sum('amount');

        $upcomingBills = $user->recurringExpenses()
            ->with(['category', 'wallet'])
            ->where('is_active', true)
            ->orderBy('next_due_date')
            ->take(4)
            ->get();

        $savingsGoals = $user->savingsGoals()->take(3)->get();

        $chartData = [
            'labels' => $labels,
            'series' => $chartSeries,
        ];

        return view('home', compact(
            'user',
            'categories',
            'wallets',
            'totalWalletBalance',
            'monthlyIncomeLogged',
            'totalBudget',
            'savings',
            'totalSpent',
            'prevMonthSpent',
            'momDeltaPercent',
            'remainingBudget',
            'categorySpending',
            'recentExpenses',
            'upcomingBills',
            'savingsGoals',
            'chartData'
        ));
    }

    /**
     * On-demand bilingual AI Monthly Insights endpoint ("Analyze My Month").
     */
    public function aiInsights(Request $request, FinancialInsightService $insightService)
    {
        $user = $request->user();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $locale = app()->getLocale();

        $result = $insightService->analyzeMonth($user, $month, $year, $locale);

        return response()->json([
            'success' => true,
            'insight' => $result,
        ]);
    }
}
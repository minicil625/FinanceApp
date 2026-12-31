<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();

        $now = now();
        $currentKey = $now->format('Y-m');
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

        // Single range query covers both current-month totals and the 6-month trend chart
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
        $totalSpent = array_sum($currentMonthTotals);
        $remainingBudget = $totalBudget - $totalSpent;

        $categorySpending = [];
        $chartSeries = [];

        foreach ($categories as $cat) {
            $spent = $currentMonthTotals[$cat->id] ?? 0;
            $budget = $totalBudget * ($cat->budget_percentage / 100);
            $style = $cat->style();

            $categorySpending[$cat->id] = [
                'category' => $cat,
                'spent' => $spent,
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

        $recentExpenses = Expense::with('categoryModel')
            ->where('user_id', $user->id)
            ->orderBy('expense_date', 'desc')
            ->take(5)
            ->get();

        $chartData = [
            'labels' => $labels,
            'series' => $chartSeries,
        ];

        return view('home', compact(
            'user',
            'categories',
            'totalBudget',
            'savings',
            'totalSpent',
            'remainingBudget',
            'categorySpending',
            'recentExpenses',
            'chartData'
        ));
    }
}
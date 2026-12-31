<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Expense;

class HomeController extends Controller
{
    public function index()
    {
        $user = User::find(session('user_id'));

        if (!$user) {
            return redirect()->route('login')->with('error', __('messages.auth_please_login'));
        }

        $categories = ['transportation', 'food', 'home_utilities', 'entertainment'];
        $now = now();
        $currentKey = $now->format('Y-m');
        $startOfWindow = $now->copy()->startOfMonth()->subMonths(5);
        $endOfWindow = $now->copy()->endOfMonth();

        // Build 6-month slots
        $monthKeys = [];
        $labels = [];
        $chartSeries = array_fill_keys($categories, []);

        for ($i = 5; $i >= 0; $i--) {
            $date = $now->copy()->startOfMonth()->subMonths($i);
            $key = $date->format('Y-m');
            $monthKeys[] = $key;
            $labels[] = $date->format('M Y');
        }

        $bucketTotals = [];
        foreach ($monthKeys as $key) {
            $bucketTotals[$key] = array_fill_keys($categories, 0);
        }

        // Single range query covers both current-month totals and the 6-month trend chart (portable across MySQL & SQLite)
        $windowExpenses = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$startOfWindow, $endOfWindow])
            ->get(['category', 'amount', 'expense_date']);

        foreach ($windowExpenses as $exp) {
            if (!$exp->expense_date) {
                continue;
            }
            $ym = $exp->expense_date->format('Y-m');
            if (isset($bucketTotals[$ym][$exp->category])) {
                $bucketTotals[$ym][$exp->category] += (int) $exp->amount;
            }
        }

        foreach ($monthKeys as $key) {
            foreach ($categories as $cat) {
                $chartSeries[$cat][] = $bucketTotals[$key][$cat];
            }
        }

        // Current month metrics
        $totalBudget = $user->getTotalBudget();
        $savings = $user->income * $user->savings_percentage / 100;
        $currentMonthTotals = $bucketTotals[$currentKey];
        $totalSpent = array_sum($currentMonthTotals);
        $remainingBudget = $totalBudget - $totalSpent;

        $categorySpending = [];
        $categoryBudgets = $user->getAllCategoryBudgets();

        foreach ($categories as $cat) {
            $spent = $currentMonthTotals[$cat];
            $budget = $categoryBudgets[$cat];
            $categorySpending[$cat] = [
                'spent' => $spent,
                'budget' => $budget,
                'remaining' => $budget - $spent,
                'percentage' => $budget > 0 ? ($spent / $budget) * 100 : 0,
            ];
        }

        // Get recent expenses (last 5)
        $recentExpenses = Expense::where('user_id', $user->id)
            ->orderBy('expense_date', 'desc')
            ->take(5)
            ->get();

        $chartData = [
            'labels' => $labels,
            'transportation' => $chartSeries['transportation'],
            'food' => $chartSeries['food'],
            'home_utilities' => $chartSeries['home_utilities'],
            'entertainment' => $chartSeries['entertainment'],
        ];

        return view('home', compact(
            'user',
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
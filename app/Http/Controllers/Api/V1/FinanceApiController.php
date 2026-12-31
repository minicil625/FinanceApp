<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Models\Wallet;
use App\Services\FinancialInsightService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class FinanceApiController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:80',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $user->ensureDefaultCategories();
        $user->ensureDefaultWallets();

        $token = $user->createToken($credentials['device_name'] ?? 'mobile-client')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'income' => $user->income,
                'savings_percentage' => $user->savings_percentage,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $prevDate = now()->setDate($year, $month, 1)->subMonth();

        $totalSpent = (int) Expense::where('user_id', $user->id)->forMonth($month, $year)->sum('amount');
        $prevSpent = (int) Expense::where('user_id', $user->id)->forMonth($prevDate->month, $prevDate->year)->sum('amount');
        $monthlyIncome = (int) $user->incomes()->forMonth($month, $year)->sum('amount');
        $totalBudget = (int) round($user->getTotalBudget());

        return response()->json([
            'period' => sprintf('%04d-%02d', $year, $month),
            'total_budget' => $totalBudget,
            'total_spent' => $totalSpent,
            'remaining_budget' => $totalBudget - $totalSpent,
            'prev_month_spent' => $prevSpent,
            'mom_delta_percent' => $prevSpent > 0 ? round((($totalSpent - $prevSpent) / $prevSpent) * 100, 1) : null,
            'monthly_income_logged' => $monthlyIncome,
            'total_wallet_balance' => (int) $wallets->sum('balance'),
            'categories_count' => $categories->count(),
            'wallets_count' => $wallets->count(),
        ]);
    }

    public function expenses(Request $request)
    {
        $user = $request->user();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $expenses = Expense::with(['categoryModel', 'wallet'])
            ->where('user_id', $user->id)
            ->forMonth($month, $year)
            ->byCategory($request->input('category', 'all'))
            ->search($request->input('search'))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(min(50, max(1, (int) $request->input('per_page', 15))));

        return response()->json($expenses);
    }

    public function storeExpense(Request $request)
    {
        $user = $request->user();
        $user->ensureDefaultCategories();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $user->id),
            ],
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'amount' => 'required|integer|min:0',
            'expense_date' => 'required|date',
        ]);

        $category = Category::where('user_id', $user->id)->findOrFail($data['category_id']);

        $expense = DB::transaction(function () use ($user, $data, $category) {
            $created = Expense::create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'wallet_id' => $data['wallet_id'] ?? null,
                'title' => trim($data['title']),
                'details' => $data['details'] ?? null,
                'category' => $category->slug,
                'amount' => (int) $data['amount'],
                'expense_date' => $data['expense_date'],
            ]);

            if (!empty($data['wallet_id']) && $data['amount'] > 0) {
                Wallet::where('id', $data['wallet_id'])
                    ->where('user_id', $user->id)
                    ->decrement('balance', (int) $data['amount']);
            }

            return $created;
        });

        return response()->json($expense->load(['categoryModel', 'wallet']), 201);
    }

    public function destroyExpense(Expense $expense)
    {
        Gate::authorize('delete', $expense);

        DB::transaction(function () use ($expense) {
            if ($expense->wallet_id && $expense->amount > 0) {
                Wallet::where('id', $expense->wallet_id)
                    ->where('user_id', $expense->user_id)
                    ->increment('balance', (int) $expense->amount);
            }

            $expense->delete();
        });

        return response()->json(['deleted' => true]);
    }

    public function categories(Request $request)
    {
        return response()->json([
            'data' => $request->user()->ensureDefaultCategories(),
        ]);
    }

    public function wallets(Request $request)
    {
        return response()->json([
            'data' => $request->user()->ensureDefaultWallets(),
        ]);
    }

    public function goals(Request $request)
    {
        return response()->json([
            'data' => $request->user()->savingsGoals()->get(),
        ]);
    }

    public function recurring(Request $request)
    {
        return response()->json([
            'data' => $request->user()->recurringExpenses()->with(['category', 'wallet'])->get(),
        ]);
    }

    public function insights(Request $request, FinancialInsightService $insightService)
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $locale = (string) $request->input('locale', app()->getLocale());

        return response()->json([
            'insight' => $insightService->analyzeMonth($request->user(), $month, $year, $locale),
        ]);
    }
}

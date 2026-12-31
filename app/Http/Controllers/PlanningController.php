<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RecurringExpense;
use App\Models\SavingsGoal;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PlanningController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        $recurringBills = $user->recurringExpenses()
            ->with(['category', 'wallet'])
            ->orderByDesc('is_active')
            ->orderBy('next_due_date')
            ->get();

        $savingsGoals = $user->savingsGoals()->get();

        $monthlyBillsTotal = (int) $recurringBills
            ->where('is_active', true)
            ->sum(function (RecurringExpense $bill) {
                return match ($bill->frequency) {
                    'daily' => $bill->amount * 30,
                    'weekly' => $bill->amount * 4,
                    'yearly' => (int) round($bill->amount / 12),
                    default => $bill->amount,
                };
            });

        $totalGoalSaved = (int) $savingsGoals->sum('current_amount');
        $totalGoalTarget = (int) $savingsGoals->sum('target_amount');

        return view('planning.index', compact(
            'user',
            'categories',
            'wallets',
            'recurringBills',
            'savingsGoals',
            'monthlyBillsTotal',
            'totalGoalSaved',
            'totalGoalTarget'
        ));
    }

    public function storeRecurring(Request $request)
    {
        $user = $request->user();
        $user->ensureDefaultCategories();

        $data = $request->validateWithBag('recurringCreate', [
            'title' => 'required|string|max:120',
            'details' => 'nullable|string|max:500',
            'amount' => 'required|integer|min:1',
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
            'frequency' => ['required', Rule::in(RecurringExpense::FREQUENCIES)],
            'next_due_date' => 'required|date',
        ]);

        $user->recurringExpenses()->create([
            'title' => trim($data['title']),
            'details' => $data['details'] ?? null,
            'amount' => (int) $data['amount'],
            'category_id' => (int) $data['category_id'],
            'wallet_id' => $data['wallet_id'] ?? null,
            'frequency' => $data['frequency'],
            'next_due_date' => $data['next_due_date'],
            'is_active' => true,
        ]);

        return redirect()->route('planning.index')->with('success', __('messages.recurring_added_success'));
    }

    public function toggleRecurring(RecurringExpense $recurringExpense)
    {
        Gate::authorize('update', $recurringExpense);

        $recurringExpense->update([
            'is_active' => !$recurringExpense->is_active,
        ]);

        return redirect()->route('planning.index')->with('success', __('messages.recurring_updated_success'));
    }

    public function payNowRecurring(RecurringExpense $recurringExpense)
    {
        Gate::authorize('update', $recurringExpense);

        $recurringExpense->processOccurrence(now());

        return redirect()->route('planning.index')->with('success', __('messages.recurring_paid_success'));
    }

    public function destroyRecurring(RecurringExpense $recurringExpense)
    {
        Gate::authorize('delete', $recurringExpense);

        $recurringExpense->delete();

        return redirect()->route('planning.index')->with('success', __('messages.recurring_deleted_success'));
    }

    public function storeGoal(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('goalCreate', [
            'name' => 'required|string|max:120',
            'target_amount' => 'required|integer|min:1',
            'current_amount' => 'nullable|integer|min:0',
            'target_date' => 'nullable|date',
            'color' => ['required', Rule::in(array_keys(Category::COLOR_STYLES))],
            'notes' => 'nullable|string|max:500',
        ]);

        $user->savingsGoals()->create([
            'name' => trim($data['name']),
            'target_amount' => (int) $data['target_amount'],
            'current_amount' => (int) ($data['current_amount'] ?? 0),
            'target_date' => $data['target_date'] ?? null,
            'color' => $data['color'],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('planning.index')->with('success', __('messages.goal_added_success'));
    }

    public function contributeGoal(Request $request, SavingsGoal $savingsGoal)
    {
        Gate::authorize('update', $savingsGoal);

        $user = $request->user();

        $data = $request->validateWithBag('goalContribute', [
            'amount' => 'required|integer|min:1',
            'action' => ['required', Rule::in(['deposit', 'withdraw'])],
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
        ]);

        DB::transaction(function () use ($savingsGoal, $user, $data) {
            $delta = (int) $data['amount'];

            if ($data['action'] === 'deposit') {
                $savingsGoal->increment('current_amount', $delta);
                if (!empty($data['wallet_id'])) {
                    Wallet::where('id', $data['wallet_id'])
                        ->where('user_id', $user->id)
                        ->decrement('balance', $delta);
                }
            } else {
                $actualWithdraw = min($delta, (int) $savingsGoal->current_amount);
                if ($actualWithdraw > 0) {
                    $savingsGoal->decrement('current_amount', $actualWithdraw);
                    if (!empty($data['wallet_id'])) {
                        Wallet::where('id', $data['wallet_id'])
                            ->where('user_id', $user->id)
                            ->increment('balance', $actualWithdraw);
                    }
                }
            }
        });

        return redirect()->route('planning.index')->with('success', __('messages.goal_updated_success'));
    }

    public function destroyGoal(SavingsGoal $savingsGoal)
    {
        Gate::authorize('delete', $savingsGoal);

        $savingsGoal->delete();

        return redirect()->route('planning.index')->with('success', __('messages.goal_deleted_success'));
    }
}

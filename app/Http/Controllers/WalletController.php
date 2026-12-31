<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Wallet;
use App\Models\WalletTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $wallets = $user->ensureDefaultWallets();

        [$month, $year] = $this->resolveMonthYear($request);

        $totalBalance = (int) $wallets->sum('balance');
        $monthlyIncome = (int) $user->incomes()->forMonth($month, $year)->sum('amount');
        $monthlyExpense = (int) Expense::where('user_id', $user->id)->forMonth($month, $year)->sum('amount');
        $netCashflow = $monthlyIncome - $monthlyExpense;

        $incomes = $user->incomes()
            ->with('wallet')
            ->forMonth($month, $year)
            ->orderByDesc('income_date')
            ->orderByDesc('id')
            ->get();

        $transfers = $user->walletTransfers()
            ->with(['fromWallet', 'toWallet'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        return view('wallets.index', compact(
            'user',
            'wallets',
            'totalBalance',
            'monthlyIncome',
            'monthlyExpense',
            'netCashflow',
            'incomes',
            'transfers',
            'month',
            'year'
        ));
    }

    public function storeWallet(Request $request)
    {
        $user = $request->user();
        $existing = $user->ensureDefaultWallets();

        $data = $request->validateWithBag('walletCreate', [
            'name' => 'required|string|max:80',
            'type' => ['required', Rule::in(Wallet::TYPES)],
            'balance' => 'required|integer',
            'color' => ['required', Rule::in(array_keys(Category::COLOR_STYLES))],
        ]);

        $user->wallets()->create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'balance' => (int) $data['balance'],
            'color' => $data['color'],
            'is_default' => $existing->isEmpty(),
        ]);

        return redirect()->route('wallets.index')->with('success', __('messages.wallet_added_success'));
    }

    public function updateWallet(Request $request, Wallet $wallet)
    {
        Gate::authorize('update', $wallet);

        $data = $request->validateWithBag('walletEdit', [
            'name' => 'required|string|max:80',
            'type' => ['required', Rule::in(Wallet::TYPES)],
            'balance' => 'required|integer',
            'color' => ['required', Rule::in(array_keys(Category::COLOR_STYLES))],
        ]);

        $wallet->update([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'balance' => (int) $data['balance'],
            'color' => $data['color'],
        ]);

        return redirect()->route('wallets.index')->with('success', __('messages.wallet_updated_success'));
    }

    public function destroyWallet(Request $request, Wallet $wallet)
    {
        Gate::authorize('delete', $wallet);

        $user = $request->user();
        if ($user->wallets()->count() <= 1) {
            return redirect()->route('wallets.index')->with('error', __('messages.wallet_cannot_delete_last'));
        }

        $wasDefault = $wallet->is_default;
        $wallet->delete();

        if ($wasDefault) {
            $next = $user->wallets()->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return redirect()->route('wallets.index')->with('success', __('messages.wallet_deleted_success'));
    }

    public function storeIncome(Request $request)
    {
        $user = $request->user();
        $user->ensureDefaultWallets();

        $data = $request->validateWithBag('incomeCreate', [
            'source' => 'required|string|max:120',
            'amount' => 'required|integer|min:1',
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'income_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->incomes()->create([
                'wallet_id' => $data['wallet_id'] ?? null,
                'source' => trim($data['source']),
                'amount' => (int) $data['amount'],
                'income_date' => $data['income_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            if (!empty($data['wallet_id'])) {
                Wallet::where('id', $data['wallet_id'])
                    ->where('user_id', $user->id)
                    ->increment('balance', (int) $data['amount']);
            }
        });

        return redirect()->route('wallets.index')->with('success', __('messages.income_added_success'));
    }

    public function destroyIncome(Income $income)
    {
        Gate::authorize('delete', $income);

        DB::transaction(function () use ($income) {
            if ($income->wallet_id && $income->amount > 0) {
                Wallet::where('id', $income->wallet_id)
                    ->where('user_id', $income->user_id)
                    ->decrement('balance', (int) $income->amount);
            }

            $income->delete();
        });

        return redirect()->route('wallets.index')->with('success', __('messages.income_deleted_success'));
    }

    public function storeTransfer(Request $request)
    {
        $user = $request->user();
        $user->ensureDefaultWallets();

        $data = $request->validateWithBag('transferCreate', [
            'from_wallet_id' => [
                'required',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'to_wallet_id' => [
                'required',
                'integer',
                'different:from_wallet_id',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'amount' => 'required|integer|min:1',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($user, $data) {
            Wallet::where('id', $data['from_wallet_id'])
                ->where('user_id', $user->id)
                ->decrement('balance', (int) $data['amount']);

            Wallet::where('id', $data['to_wallet_id'])
                ->where('user_id', $user->id)
                ->increment('balance', (int) $data['amount']);

            WalletTransfer::create([
                'user_id' => $user->id,
                'from_wallet_id' => (int) $data['from_wallet_id'],
                'to_wallet_id' => (int) $data['to_wallet_id'],
                'amount' => (int) $data['amount'],
                'transfer_date' => $data['transfer_date'],
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('wallets.index')->with('success', __('messages.transfer_completed_success'));
    }
}

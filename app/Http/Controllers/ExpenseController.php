<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Wallet;
use App\Services\ReceiptParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    protected ReceiptParserService $receiptParser;

    public function __construct(ReceiptParserService $receiptParser)
    {
        $this->receiptParser = $receiptParser;
    }

    // Show all expenses with filters, keyword search, sorting, and pagination
    public function index(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $category = $request->input('category', 'all');
        $walletFilter = $request->input('wallet', 'all');
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'date_desc');

        $query = $this->buildFilteredQuery($user->id, $month, $year, $category, $walletFilter, $search, $sort);
        $expenses = $query->paginate(12)->withQueryString();

        // Single query for the selected month's category budget summary
        $monthlyRows = Expense::where('user_id', $user->id)
            ->forMonth($month, $year)
            ->get(['category_id', 'category', 'amount']);

        $categoriesById = $categories->keyBy('id');
        $categoriesBySlug = $categories->keyBy('slug');
        $spentByCategoryId = array_fill_keys($categories->pluck('id')->all(), 0);

        foreach ($monthlyRows as $row) {
            $catId = $row->category_id && $categoriesById->has($row->category_id)
                ? $row->category_id
                : ($categoriesBySlug->get($row->category)?->id);

            if ($catId && isset($spentByCategoryId[$catId])) {
                $spentByCategoryId[$catId] += (int) $row->amount;
            }
        }

        $totalBudget = $user->getTotalBudget();
        $categorySpending = [];

        foreach ($categories as $cat) {
            $spent = $spentByCategoryId[$cat->id] ?? 0;
            $budget = $totalBudget * ($cat->budget_percentage / 100);
            $categorySpending[$cat->id] = [
                'category' => $cat,
                'spent' => $spent,
                'budget' => $budget,
                'remaining' => $budget - $spent,
                'percentage' => $budget > 0 ? ($spent / $budget) * 100 : 0,
            ];
        }

        $totalSpent = array_sum($spentByCategoryId);
        $totalRemaining = $totalBudget - $totalSpent;

        return view('expenses.index', compact(
            'expenses',
            'user',
            'categories',
            'wallets',
            'categorySpending',
            'totalBudget',
            'totalSpent',
            'totalRemaining',
            'month',
            'year',
            'category',
            'walletFilter',
            'search',
            'sort'
        ));
    }

    // Export filtered expenses as UTF-8 CSV (with Excel BOM & CSV formula sanitization)
    public function exportCsv(Request $request)
    {
        $user = $request->user();
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $category = $request->input('category', 'all');
        $walletFilter = $request->input('wallet', 'all');
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'date_desc');

        $rows = $this->buildFilteredQuery($user->id, $month, $year, $category, $walletFilter, $search, $sort)->get();
        $filename = sprintf('fillup-expenses-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Date', 'Title', 'Category', 'Wallet', 'Amount (IDR)', 'Details']);

            foreach ($rows as $expense) {
                fputcsv($handle, [
                    $expense->expense_date->format('Y-m-d'),
                    $this->sanitizeCsvCell($expense->title),
                    $this->sanitizeCsvCell($expense->categoryModel?->displayName() ?? ucfirst($expense->category)),
                    $this->sanitizeCsvCell($expense->wallet?->name ?? ''),
                    (int) $expense->amount,
                    $this->sanitizeCsvCell((string) ($expense->details ?? '')),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // Printable monthly PDF-ready report view
    public function exportReport(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $category = $request->input('category', 'all');
        $walletFilter = $request->input('wallet', 'all');
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'date_desc');

        $expenses = $this->buildFilteredQuery($user->id, $month, $year, $category, $walletFilter, $search, $sort)->get();
        $totalBudget = $user->getTotalBudget();
        $totalSpent = (int) $expenses->sum('amount');
        $monthlyIncomeLogged = (int) $user->incomes()->forMonth($month, $year)->sum('amount');

        $categoriesById = $categories->keyBy('id');
        $categoriesBySlug = $categories->keyBy('slug');
        $spentByCat = array_fill_keys($categories->pluck('id')->all(), 0);

        foreach ($expenses as $expense) {
            $catId = $expense->category_id && $categoriesById->has($expense->category_id)
                ? $expense->category_id
                : ($categoriesBySlug->get($expense->category)?->id);
            if ($catId && isset($spentByCat[$catId])) {
                $spentByCat[$catId] += (int) $expense->amount;
            }
        }

        $categorySummary = [];
        foreach ($categories as $cat) {
            $spent = $spentByCat[$cat->id] ?? 0;
            $budget = $totalBudget * ($cat->budget_percentage / 100);
            $categorySummary[] = [
                'category' => $cat,
                'spent' => $spent,
                'budget' => $budget,
                'percentage' => $budget > 0 ? round(($spent / $budget) * 100, 1) : 0,
            ];
        }

        return view('expenses.report', compact(
            'user',
            'expenses',
            'categorySummary',
            'totalBudget',
            'totalSpent',
            'monthlyIncomeLogged',
            'month',
            'year'
        ));
    }

    // Show create form
    public function create(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        return view('expenses.create', compact('categories', 'wallets'));
    }

    /**
     * Parse receipt and return extracted data (including date & itemized details) matched to the user's categories.
     */
    public function parseReceipt(Request $request)
    {
        $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            $previousTemp = $request->session()->get('pending_receipt_path');
            if ($this->isValidTempReceiptPath($previousTemp)) {
                Storage::disk('local')->delete($previousTemp);
            }

            $file = $request->file('receipt');
            $path = $file->store('temp_receipts', 'local');
            $fullPath = Storage::disk('local')->path($path);

            $request->session()->put('pending_receipt_path', $path);

            $userCategories = $request->user()->ensureDefaultCategories();
            $categoryInputs = $userCategories->map(fn (Category $cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name,
            ])->values()->all();

            $result = $this->receiptParser->parseReceipt($fullPath, $categoryInputs);
            $matchedCategory = $userCategories->firstWhere('slug', $result['category'] ?? '')
                ?? $userCategories->first();

            return response()->json([
                'success' => $result['success'],
                'data' => [
                    'title' => $result['title'] ?? '',
                    'category' => $matchedCategory?->slug ?? ($result['category'] ?? ''),
                    'category_id' => $matchedCategory?->id,
                    'amount' => $result['amount'] ?? 0,
                    'expense_date' => $result['expense_date'] ?? null,
                    'details' => $result['details'] ?? '',
                ],
                'temp_path' => $path,
                'message' => $result['error'] ?? 'Receipt parsed successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing receipt: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Save new expense and debit selected wallet if provided
    public function store(Request $request)
    {
        $user = $request->user();
        $user->ensureDefaultCategories();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'category_id' => [
                'required_without:category',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $user->id),
            ],
            'category' => [
                'required_without:category_id',
                'nullable',
                'string',
                Rule::exists('categories', 'slug')->where('user_id', $user->id),
            ],
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'amount' => 'required|integer|min:0',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'temp_receipt_path' => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        $resolvedCategory = $this->resolveUserCategory($user->id, $data['category_id'] ?? null, $data['category'] ?? null);
        $data['category_id'] = $resolvedCategory->id;
        $data['category'] = $resolvedCategory->slug;

        $sessionTempPath = $request->session()->pull('pending_receipt_path');

        if ($request->hasFile('receipt')) {
            $data['receipt'] = $request->file('receipt')->store('receipts', 'local');

            if ($this->isValidTempReceiptPath($sessionTempPath)) {
                Storage::disk('local')->delete($sessionTempPath);
            }
        } elseif ($request->filled('temp_receipt_path')) {
            $requestedTempPath = $request->input('temp_receipt_path');

            if (
                is_string($sessionTempPath)
                && hash_equals($sessionTempPath, $requestedTempPath)
                && $this->isValidTempReceiptPath($sessionTempPath)
                && Storage::disk('local')->exists($sessionTempPath)
            ) {
                $newPath = 'receipts/' . basename($sessionTempPath);
                Storage::disk('local')->move($sessionTempPath, $newPath);
                $data['receipt'] = $newPath;
            }
        }

        unset($data['temp_receipt_path']);
        $data['user_id'] = $user->id;

        DB::transaction(function () use ($data, $user) {
            Expense::create($data);

            if (!empty($data['wallet_id']) && $data['amount'] > 0) {
                Wallet::where('id', $data['wallet_id'])
                    ->where('user_id', $user->id)
                    ->decrement('balance', (int) $data['amount']);
            }
        });

        return redirect()->route('expenses.index')->with('success', __('messages.expense_added_success'));
    }

    // Serve private receipt file only to its owner
    public function showReceipt(Expense $expense)
    {
        Gate::authorize('view', $expense);

        if (!$expense->receipt) {
            abort(404);
        }

        if (Storage::disk('local')->exists($expense->receipt)) {
            return Storage::disk('local')->response($expense->receipt);
        }

        if (Storage::disk('public')->exists($expense->receipt)) {
            return Storage::disk('public')->response($expense->receipt);
        }

        abort(404);
    }

    // Edit form
    public function edit(Request $request, Expense $expense)
    {
        Gate::authorize('update', $expense);
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();
        $wallets = $user->ensureDefaultWallets();

        return view('expenses.edit', compact('expense', 'categories', 'wallets'));
    }

    // Update record and reconcile wallet balances atomically
    public function update(Request $request, Expense $expense)
    {
        Gate::authorize('update', $expense);

        $user = $request->user();
        $user->ensureDefaultCategories();

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'category_id' => [
                'required_without:category',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $user->id),
            ],
            'category' => [
                'required_without:category_id',
                'nullable',
                'string',
                Rule::exists('categories', 'slug')->where('user_id', $user->id),
            ],
            'wallet_id' => [
                'nullable',
                'integer',
                Rule::exists('wallets', 'id')->where('user_id', $user->id),
            ],
            'amount' => 'required|integer|min:0',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'temp_receipt_path' => 'nullable|string',
            'remove_receipt' => 'nullable|boolean',
            'expense_date' => 'required|date',
        ]);

        $resolvedCategory = $this->resolveUserCategory($user->id, $data['category_id'] ?? null, $data['category'] ?? null);
        $data['category_id'] = $resolvedCategory->id;
        $data['category'] = $resolvedCategory->slug;

        $sessionTempPath = $request->session()->pull('pending_receipt_path');

        if ($request->hasFile('receipt')) {
            $oldReceipt = $expense->receipt;
            $data['receipt'] = $request->file('receipt')->store('receipts', 'local');
            $this->deleteReceiptFile($oldReceipt);

            if ($this->isValidTempReceiptPath($sessionTempPath)) {
                Storage::disk('local')->delete($sessionTempPath);
            }
        } elseif ($request->filled('temp_receipt_path')) {
            $requestedTempPath = $request->input('temp_receipt_path');

            if (
                is_string($sessionTempPath)
                && hash_equals($sessionTempPath, $requestedTempPath)
                && $this->isValidTempReceiptPath($sessionTempPath)
                && Storage::disk('local')->exists($sessionTempPath)
            ) {
                $oldReceipt = $expense->receipt;
                $newPath = 'receipts/' . basename($sessionTempPath);
                Storage::disk('local')->move($sessionTempPath, $newPath);
                $data['receipt'] = $newPath;
                $this->deleteReceiptFile($oldReceipt);
            }
        } elseif ($request->boolean('remove_receipt') && $expense->receipt) {
            $this->deleteReceiptFile($expense->receipt);
            $data['receipt'] = null;
        }

        unset($data['temp_receipt_path'], $data['remove_receipt']);

        DB::transaction(function () use ($expense, $data, $user) {
            $oldWalletId = $expense->wallet_id;
            $oldAmount = (int) $expense->amount;
            $newWalletId = array_key_exists('wallet_id', $data) ? $data['wallet_id'] : $oldWalletId;
            $newAmount = (int) $data['amount'];

            if ($oldWalletId && $oldAmount > 0) {
                Wallet::where('id', $oldWalletId)
                    ->where('user_id', $user->id)
                    ->increment('balance', $oldAmount);
            }

            $expense->update($data);

            if ($newWalletId && $newAmount > 0) {
                Wallet::where('id', $newWalletId)
                    ->where('user_id', $user->id)
                    ->decrement('balance', $newAmount);
            }
        });

        return redirect()->route('expenses.index')->with('success', __('messages.expense_updated_success'));
    }

    // Delete expense and refund linked wallet balance
    public function destroy(Expense $expense)
    {
        Gate::authorize('delete', $expense);

        $receipt = $expense->receipt;

        DB::transaction(function () use ($expense) {
            if ($expense->wallet_id && $expense->amount > 0) {
                Wallet::where('id', $expense->wallet_id)
                    ->where('user_id', $expense->user_id)
                    ->increment('balance', (int) $expense->amount);
            }

            $expense->delete();
        });

        $this->deleteReceiptFile($receipt);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_deleted_success'));
    }

    protected function buildFilteredQuery(
        int $userId,
        int $month,
        int $year,
        mixed $category,
        mixed $walletFilter,
        string $search,
        string $sort
    ) {
        $query = Expense::with(['categoryModel', 'wallet'])
            ->where('user_id', $userId)
            ->forMonth($month, $year)
            ->byCategory($category)
            ->search($search);

        if ($walletFilter && $walletFilter !== 'all' && is_numeric($walletFilter)) {
            $query->where('wallet_id', (int) $walletFilter);
        }

        return match ($sort) {
            'date_asc' => $query->orderBy('expense_date', 'asc')->orderBy('id', 'asc'),
            'amount_desc' => $query->orderBy('amount', 'desc')->orderBy('expense_date', 'desc'),
            'amount_asc' => $query->orderBy('amount', 'asc')->orderBy('expense_date', 'desc'),
            default => $query->orderBy('expense_date', 'desc')->orderBy('id', 'desc'),
        };
    }

    protected function sanitizeCsvCell(string $value): string
    {
        // Guard against CSV formula injection in spreadsheet apps
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    protected function resolveUserCategory(int $userId, mixed $categoryId, ?string $categorySlug): Category
    {
        if ($categoryId) {
            return Category::where('user_id', $userId)->findOrFail($categoryId);
        }

        return Category::where('user_id', $userId)->where('slug', $categorySlug)->firstOrFail();
    }

    protected function isValidTempReceiptPath(?string $path): bool
    {
        if (!$path || !str_starts_with($path, 'temp_receipts/')) {
            return false;
        }

        $filename = substr($path, strlen('temp_receipts/'));

        return $filename !== ''
            && $filename === basename($filename)
            && !str_contains($filename, '..')
            && !str_contains($filename, '/')
            && !str_contains($filename, '\\');
    }

    protected function deleteReceiptFile(?string $path): void
    {
        if (!$path) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Services\ReceiptParserService;
use Illuminate\Http\Request;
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

    // show all expenses with filters
    public function index(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $category = $request->input('category', 'all');

        $expenses = Expense::with('categoryModel')
            ->where('user_id', $user->id)
            ->forMonth($month, $year)
            ->byCategory($category)
            ->orderBy('expense_date', 'desc')
            ->get();

        // Single grouped query for the selected month across all user categories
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
            'categorySpending',
            'totalBudget',
            'totalSpent',
            'totalRemaining',
            'month',
            'year',
            'category'
        ));
    }

    // show form
    public function create(Request $request)
    {
        $categories = $request->user()->ensureDefaultCategories();

        return view('expenses.create', compact('categories'));
    }

    /**
     * Parse receipt and return extracted data matched to the user's categories.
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

    // save new expense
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

        Expense::create($data);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_added_success'));
    }

    // serve private receipt file only to its owner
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

    // edit form
    public function edit(Request $request, Expense $expense)
    {
        Gate::authorize('update', $expense);
        $categories = $request->user()->ensureDefaultCategories();

        return view('expenses.edit', compact('expense', 'categories'));
    }

    // update record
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

        $expense->update($data);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_updated_success'));
    }

    // delete
    public function destroy(Expense $expense)
    {
        Gate::authorize('delete', $expense);

        $receipt = $expense->receipt;
        $expense->delete();
        $this->deleteReceiptFile($receipt);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_deleted_success'));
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
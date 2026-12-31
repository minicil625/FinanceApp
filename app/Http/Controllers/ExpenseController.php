<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Expense;
use App\Models\User;
use App\Services\ReceiptParserService;

class ExpenseController extends Controller
{
    protected $receiptParser;

    public function __construct(ReceiptParserService $receiptParser)
    {
        $this->receiptParser = $receiptParser;
    }

    // show all expenses with filters
    public function index(Request $request)
    {
        $user = User::find(session('user_id'));

        if (!$user) {
            return redirect()->route('login')->with('error', __('messages.auth_please_login'));
        }

        // Get filter parameters or use current month/year
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);
        $category = $request->input('category', 'all');

        // Get expenses with filters
        $expenses = Expense::where('user_id', $user->id)
            ->forMonth($month, $year)
            ->byCategory($category)
            ->orderBy('expense_date', 'desc')
            ->get();

        // Calculate spending by category for the selected month in a single grouped query
        $categorySpending = [];
        $categoryBudgets = $user->getAllCategoryBudgets();
        $categoryPercentages = $user->getCategoryPercentages();

        $monthlySums = Expense::where('user_id', $user->id)
            ->forMonth($month, $year)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        foreach (['transportation', 'food', 'home_utilities', 'entertainment'] as $cat) {
            $spent = (int) ($monthlySums[$cat] ?? 0);

            $categorySpending[$cat] = [
                'spent' => $spent,
                'budget' => $categoryBudgets[$cat],
                'remaining' => $categoryBudgets[$cat] - $spent,
                'percentage' => $categoryBudgets[$cat] > 0 ? ($spent / $categoryBudgets[$cat]) * 100 : 0,
            ];
        }

        // Total budget and spending
        $totalBudget = $user->getTotalBudget();
        $totalSpent = array_sum(array_column($categorySpending, 'spent'));
        $totalRemaining = $totalBudget - $totalSpent;

        return view('expenses.index', compact(
            'expenses',
            'user',
            'categorySpending',
            'totalBudget',
            'totalSpent',
            'totalRemaining',
            'month',
            'year',
            'category',
            'categoryPercentages'
        ));
    }

    // show form
    public function create()
    {
        return view('expenses.create');
    }

    /**
     * Parse receipt and return extracted data
     */
    public function parseReceipt(Request $request)
    {
        $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        try {
            // Clean up any previous unused temp receipt stored in this session
            $previousTemp = $request->session()->get('pending_receipt_path');
            if ($this->isValidTempReceiptPath($previousTemp)) {
                Storage::disk('local')->delete($previousTemp);
            }

            // Store the file temporarily on the private local disk
            $file = $request->file('receipt');
            $path = $file->store('temp_receipts', 'local');
            $fullPath = Storage::disk('local')->path($path);

            // Bind temp receipt path to the current user session to prevent traversal/hijacking
            $request->session()->put('pending_receipt_path', $path);

            // Parse the receipt
            $result = $this->receiptParser->parseReceipt($fullPath);

            return response()->json([
                'success' => $result['success'],
                'data' => [
                    'title' => $result['title'] ?? '',
                    'category' => $result['category'] ?? '',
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
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'category' => 'required|in:transportation,food,home_utilities,entertainment',
            'amount' => 'required|integer|min:0',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'temp_receipt_path' => 'nullable|string',
            'expense_date' => 'required|date',
        ]);

        $sessionTempPath = $request->session()->pull('pending_receipt_path');

        // Handle receipt file
        if ($request->hasFile('receipt')) {
            $data['receipt'] = $request->file('receipt')->store('receipts', 'local');

            if ($this->isValidTempReceiptPath($sessionTempPath)) {
                Storage::disk('local')->delete($sessionTempPath);
            }
        } elseif ($request->filled('temp_receipt_path')) {
            $requestedTempPath = $request->input('temp_receipt_path');

            // Only allow moving the exact temp file created by this session inside temp_receipts/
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

        // Remove temp_receipt_path from data
        unset($data['temp_receipt_path']);

        $data['user_id'] = session('user_id');

        Expense::create($data);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_added_success'));
    }

    // serve private receipt file only to its owner
    public function showReceipt(Expense $expense)
    {
        if ($expense->user_id != session('user_id')) {
            abort(403);
        }

        if (!$expense->receipt) {
            abort(404);
        }

        if (Storage::disk('local')->exists($expense->receipt)) {
            return Storage::disk('local')->response($expense->receipt);
        }

        // Backward compatibility for legacy receipts stored on the public disk
        if (Storage::disk('public')->exists($expense->receipt)) {
            return Storage::disk('public')->response($expense->receipt);
        }

        abort(404);
    }

    // edit form
    public function edit(Expense $expense)
    {
        if ($expense->user_id != session('user_id')) {
            abort(403);
        }

        return view('expenses.edit', compact('expense'));
    }

    // update record
    public function update(Request $request, Expense $expense)
    {
        if ($expense->user_id != session('user_id')) {
            abort(403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'details' => 'nullable|string',
            'category' => 'required|in:transportation,food,home_utilities,entertainment',
            'amount' => 'required|integer|min:0',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'temp_receipt_path' => 'nullable|string',
            'remove_receipt' => 'nullable|boolean',
            'expense_date' => 'required|date',
        ]);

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
        if ($expense->user_id != session('user_id')) {
            abort(403);
        }

        $receipt = $expense->receipt;
        $expense->delete();
        $this->deleteReceiptFile($receipt);

        return redirect()->route('expenses.index')->with('success', __('messages.expense_deleted_success'));
    }

    /**
     * Validate that a temp receipt path stays strictly inside temp_receipts/ with no traversal.
     */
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

    /**
     * Remove a stored receipt file from private storage (and legacy public storage if present).
     */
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
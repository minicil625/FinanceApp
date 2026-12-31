<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\PlanningController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Welcome Page (Root)
Route::get('/', [AuthController::class, 'showWelcome'])->name('welcome');


// =========================
// Authentication Routes
// =========================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// =========================
// Protected Routes (Standard Laravel Auth)
// =========================
Route::middleware('auth')->group(function () {

    // Email Verification (non-blocking)
    Route::get('/email/verify', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Home & AI Insights
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/home/ai-insights', [HomeController::class, 'aiInsights'])
        ->middleware('throttle:6,1')
        ->name('home.aiInsights');

    // Profile & Custom Category Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/personal', [ProfileController::class, 'updatePersonal'])->name('profile.update.personal');
    Route::post('/profile/financial', [ProfileController::class, 'updateFinancial'])->name('profile.update.financial');
    Route::post('/profile/categories', [ProfileController::class, 'updateCategories'])->name('profile.update.categories');
    Route::post('/profile/categories/create', [ProfileController::class, 'storeCategory'])->name('profile.categories.store');
    Route::post('/profile/categories/{category}/delete', [ProfileController::class, 'destroyCategory'])->name('profile.categories.destroy');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update.password');

    // Wallets, Real Income & Transfers
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'storeWallet'])->name('wallets.store');
    Route::post('/wallets/{wallet}', [WalletController::class, 'updateWallet'])->name('wallets.update');
    Route::post('/wallets/{wallet}/delete', [WalletController::class, 'destroyWallet'])->name('wallets.destroy');
    Route::post('/incomes', [WalletController::class, 'storeIncome'])->name('incomes.store');
    Route::post('/incomes/{income}/delete', [WalletController::class, 'destroyIncome'])->name('incomes.destroy');
    Route::post('/transfers', [WalletController::class, 'storeTransfer'])->name('transfers.store');

    // Planning: Recurring Bills & Savings Goals
    Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
    Route::post('/planning/recurring', [PlanningController::class, 'storeRecurring'])->name('planning.recurring.store');
    Route::post('/planning/recurring/{recurringExpense}/toggle', [PlanningController::class, 'toggleRecurring'])->name('planning.recurring.toggle');
    Route::post('/planning/recurring/{recurringExpense}/pay', [PlanningController::class, 'payNowRecurring'])->name('planning.recurring.pay');
    Route::post('/planning/recurring/{recurringExpense}/delete', [PlanningController::class, 'destroyRecurring'])->name('planning.recurring.destroy');
    Route::post('/planning/goals', [PlanningController::class, 'storeGoal'])->name('planning.goals.store');
    Route::post('/planning/goals/{savingsGoal}/contribute', [PlanningController::class, 'contributeGoal'])->name('planning.goals.contribute');
    Route::post('/planning/goals/{savingsGoal}/delete', [PlanningController::class, 'destroyGoal'])->name('planning.goals.destroy');

    // Expense Routes (exports declared before {expense} wildcards)
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/expenses/export/csv', [ExpenseController::class, 'exportCsv'])->name('expenses.export.csv');
    Route::get('/expenses/export/report', [ExpenseController::class, 'exportReport'])->name('expenses.export.report');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');

    // Receipt parsing endpoint (rate-limited)
    Route::post('/expenses/parse-receipt', [ExpenseController::class, 'parseReceipt'])
        ->middleware('throttle:10,1')
        ->name('expenses.parseReceipt');

    // Authorized private receipt viewer
    Route::get('/expenses/{expense}/receipt', [ExpenseController::class, 'showReceipt'])->name('expenses.receipt');

    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::post('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');

    Route::post('/expenses/{expense}/delete', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
});

// =========================
// Language Switcher
// =========================
Route::get('/locale/{lang}', function ($lang) {
    if (!in_array($lang, ['en', 'id'])) {
        $lang = 'en';
    }

    session(['locale' => $lang]);

    return redirect()->back();
});
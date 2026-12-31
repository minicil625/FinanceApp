<?php

use App\Http\Controllers\Api\V1\FinanceApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [FinanceApiController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('api.v1.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [FinanceApiController::class, 'logout'])->name('api.v1.logout');
        Route::get('/dashboard', [FinanceApiController::class, 'dashboard'])->name('api.v1.dashboard');
        Route::get('/categories', [FinanceApiController::class, 'categories'])->name('api.v1.categories');
        Route::get('/wallets', [FinanceApiController::class, 'wallets'])->name('api.v1.wallets');
        Route::get('/goals', [FinanceApiController::class, 'goals'])->name('api.v1.goals');
        Route::get('/recurring', [FinanceApiController::class, 'recurring'])->name('api.v1.recurring');

        Route::get('/expenses', [FinanceApiController::class, 'expenses'])->name('api.v1.expenses.index');
        Route::post('/expenses', [FinanceApiController::class, 'storeExpense'])->name('api.v1.expenses.store');
        Route::delete('/expenses/{expense}', [FinanceApiController::class, 'destroyExpense'])->name('api.v1.expenses.destroy');

        Route::post('/insights', [FinanceApiController::class, 'insights'])
            ->middleware('throttle:6,1')
            ->name('api.v1.insights');
    });
});

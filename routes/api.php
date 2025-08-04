<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\JournalEntryController;
use App\Http\Controllers\Api\AccountingReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Nelium POS Suite API Routes
| All routes are prefixed with /api and use Sanctum authentication
|
*/

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login']);

// Protected routes (authentication required)
Route::middleware('auth:sanctum')->group(function () {
    // Authentication routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Product routes
    Route::apiResource('products', ProductController::class);
    Route::get('/products/search/barcode', [ProductController::class, 'searchByBarcode']);
    Route::get('/products/alerts/low-stock', [ProductController::class, 'lowStock']);

    // Sales routes
    Route::apiResource('sales', SaleController::class)->only(['index', 'store', 'show']);
    Route::get('/sales/today', [SaleController::class, 'todaysSales']);
    Route::get('/sales/summary', [SaleController::class, 'salesSummary']);

    // Inventory routes
    Route::prefix('inventory')->group(function () {
        Route::get('/movements', [InventoryController::class, 'stockMovements']);
        Route::post('/adjust', [InventoryController::class, 'adjustStock']);
        Route::post('/bulk-adjust', [InventoryController::class, 'bulkAdjustStock']);
        Route::get('/low-stock', [InventoryController::class, 'lowStock']);
        Route::get('/valuation', [InventoryController::class, 'inventoryValuation']);
        Route::get('/movements/summary', [InventoryController::class, 'stockMovementSummary']);
        Route::get('/products/{productId}/history', [InventoryController::class, 'productStockHistory']);
    });

    // Reports routes
    Route::prefix('reports')->group(function () {
        Route::get('/trial-balance', [ReportController::class, 'trialBalance']);
        Route::get('/profit-loss', [ReportController::class, 'profitLoss']);
        Route::get('/inventory', [ReportController::class, 'inventoryReport']);
        Route::get('/sales', [ReportController::class, 'salesReport']);
    });

    // Accounting routes
    Route::apiResource('accounts', AccountController::class);
    Route::post('/accounts/{account}/toggle-active', [AccountController::class, 'toggleActive']);
    Route::get('/accounts/by-type/{type}', [AccountController::class, 'byType']);

    // Journal Entry routes
    Route::apiResource('journal-entries', JournalEntryController::class);
    Route::get('/journal-entries/next-number', [JournalEntryController::class, 'nextEntryNumber']);

    // Accounting Reports routes
    Route::prefix('accounting-reports')->group(function () {
        Route::get('/trial-balance', [AccountingReportController::class, 'trialBalance']);
        Route::get('/profit-loss', [AccountingReportController::class, 'profitLoss']);
        Route::get('/balance-sheet', [AccountingReportController::class, 'balanceSheet']);
        Route::get('/general-ledger/{account}', [AccountingReportController::class, 'generalLedger']);
    });
});

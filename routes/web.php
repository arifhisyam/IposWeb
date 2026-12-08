<?php

use App\Http\Controllers\ModulePageController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [ModulePageController::class, 'dashboard'])->name('dashboard');

    Route::prefix('master-data')->name('master-data.')->group(function () {
        Route::get('/', [ModulePageController::class, 'masterData'])->name('index');
        Route::get('items', [ModulePageController::class, 'items'])->name('items');
        Route::get('suppliers', [ModulePageController::class, 'suppliers'])->name('suppliers');
        Route::get('customers', [ModulePageController::class, 'customers'])->name('customers');
        Route::get('salesmen', [ModulePageController::class, 'salesmen'])->name('salesmen');
        Route::get('references', [ModulePageController::class, 'references'])->name('references');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [ModulePageController::class, 'purchases'])->name('index');
        Route::get('orders', [ModulePageController::class, 'purchaseOrders'])->name('orders');
        Route::get('invoices', [ModulePageController::class, 'purchaseInvoices'])->name('invoices');
        Route::get('returns', [ModulePageController::class, 'purchaseReturns'])->name('returns');
        Route::get('payments', [ModulePageController::class, 'payablePayments'])->name('payments');
    });

    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [ModulePageController::class, 'sales'])->name('index');
        Route::get('orders', [ModulePageController::class, 'salesOrders'])->name('orders');
        Route::get('invoices', [ModulePageController::class, 'saleInvoices'])->name('invoices');
        Route::get('returns', [ModulePageController::class, 'saleReturns'])->name('returns');
        Route::get('payments', [ModulePageController::class, 'receivablePayments'])->name('payments');
    });

    Route::get('pos', [ModulePageController::class, 'pos'])->name('pos.index');
    Route::get('inventory', [ModulePageController::class, 'inventory'])->name('inventory.index');
    Route::get('accounting', [ModulePageController::class, 'accounting'])->name('accounting.index');
    Route::get('data-process', [ModulePageController::class, 'dataProcess'])->name('data-process.index');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ModulePageController::class, 'reports'])->name('index');
        Route::get('sales', [ModulePageController::class, 'reportSales'])->name('sales');
        Route::get('payables-receivables', [ModulePageController::class, 'reportPayablesReceivables'])->name('payables-receivables');
        Route::get('inventory', [ModulePageController::class, 'reportInventory'])->name('inventory');
        Route::get('profit-loss', [ModulePageController::class, 'reportProfitLoss'])->name('profit-loss');
    });

    Route::get('settings', [ModulePageController::class, 'settings'])->name('settings.index');
});

require __DIR__.'/auth.php';

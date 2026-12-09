<?php

use App\Http\Controllers\ModulePageController;
use App\Http\Controllers\Settings\AuditLogController;
use App\Http\Controllers\Settings\GeneralSettingController;
use App\Http\Controllers\Settings\NumberFormatController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\UserController;
use App\Support\PermissionRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$modulePermission = fn (string $module): string => 'permission:'.implode('|', PermissionRegistry::viewCodesForModule($module));

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route(PermissionRegistry::firstAccessibleRouteName(Auth::user()) ?? 'dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'active'])->group(function () use ($modulePermission) {
    Route::get('dashboard', [ModulePageController::class, 'dashboard'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::prefix('master-data')->name('master-data.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'masterData'])
            ->middleware($modulePermission('master-data'))
            ->name('index');
        Route::get('items', [ModulePageController::class, 'items'])
            ->middleware('permission:master-data.items.view')
            ->name('items');
        Route::get('suppliers', [ModulePageController::class, 'suppliers'])
            ->middleware('permission:master-data.suppliers.view')
            ->name('suppliers');
        Route::get('customers', [ModulePageController::class, 'customers'])
            ->middleware('permission:master-data.customers.view')
            ->name('customers');
        Route::get('salesmen', [ModulePageController::class, 'salesmen'])
            ->middleware('permission:master-data.salesmen.view')
            ->name('salesmen');
        Route::get('references', [ModulePageController::class, 'references'])
            ->middleware('permission:master-data.references.view')
            ->name('references');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'purchases'])
            ->middleware($modulePermission('purchases'))
            ->name('index');
        Route::get('orders', [ModulePageController::class, 'purchaseOrders'])
            ->middleware('permission:purchases.orders.view')
            ->name('orders');
        Route::get('invoices', [ModulePageController::class, 'purchaseInvoices'])
            ->middleware('permission:purchases.invoices.view')
            ->name('invoices');
        Route::get('returns', [ModulePageController::class, 'purchaseReturns'])
            ->middleware('permission:purchases.returns.view')
            ->name('returns');
        Route::get('payments', [ModulePageController::class, 'payablePayments'])
            ->middleware('permission:purchases.payments.view')
            ->name('payments');
    });

    Route::prefix('sales')->name('sales.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'sales'])
            ->middleware($modulePermission('sales'))
            ->name('index');
        Route::get('orders', [ModulePageController::class, 'salesOrders'])
            ->middleware('permission:sales.orders.view')
            ->name('orders');
        Route::get('invoices', [ModulePageController::class, 'saleInvoices'])
            ->middleware('permission:sales.invoices.view')
            ->name('invoices');
        Route::get('returns', [ModulePageController::class, 'saleReturns'])
            ->middleware('permission:sales.returns.view')
            ->name('returns');
        Route::get('payments', [ModulePageController::class, 'receivablePayments'])
            ->middleware('permission:sales.payments.view')
            ->name('payments');
    });

    Route::get('pos', [ModulePageController::class, 'pos'])
        ->middleware('permission:pos.view')
        ->name('pos.index');

    Route::prefix('inventory')->name('inventory.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'inventory'])
            ->middleware($modulePermission('inventory'))
            ->name('index');
        Route::get('opening', [ModulePageController::class, 'inventoryOpening'])
            ->middleware('permission:inventory.opening.view')
            ->name('opening');
        Route::get('in', [ModulePageController::class, 'inventoryIn'])
            ->middleware('permission:inventory.in.view')
            ->name('in');
        Route::get('out', [ModulePageController::class, 'inventoryOut'])
            ->middleware('permission:inventory.out.view')
            ->name('out');
        Route::get('opname', [ModulePageController::class, 'inventoryOpname'])
            ->middleware('permission:inventory.opname.view')
            ->name('opname');
        Route::get('transfer', [ModulePageController::class, 'inventoryTransfer'])
            ->middleware('permission:inventory.transfer.view')
            ->name('transfer');
        Route::get('assembly', [ModulePageController::class, 'inventoryAssembly'])
            ->middleware('permission:inventory.assembly.view')
            ->name('assembly');
        Route::get('stock-card', [ModulePageController::class, 'inventoryStockCard'])
            ->middleware('permission:inventory.stock-card.view')
            ->name('stock-card');
    });

    Route::prefix('accounting')->name('accounting.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'accounting'])
            ->middleware($modulePermission('accounting'))
            ->name('index');
        Route::get('accounts', [ModulePageController::class, 'accountingAccounts'])
            ->middleware('permission:accounting.accounts.view')
            ->name('accounts');
        Route::get('account-settings', [ModulePageController::class, 'accountingSettings'])
            ->middleware('permission:accounting.account-settings.view')
            ->name('account-settings');
        Route::get('journals', [ModulePageController::class, 'accountingJournals'])
            ->middleware('permission:accounting.journals.view')
            ->name('journals');
        Route::get('cash-in', [ModulePageController::class, 'accountingCashIn'])
            ->middleware('permission:accounting.cash-in.view')
            ->name('cash-in');
        Route::get('cash-out', [ModulePageController::class, 'accountingCashOut'])
            ->middleware('permission:accounting.cash-out.view')
            ->name('cash-out');
        Route::get('cash-transfer', [ModulePageController::class, 'accountingCashTransfer'])
            ->middleware('permission:accounting.cash-transfer.view')
            ->name('cash-transfer');
    });

    Route::prefix('data-process')->name('data-process.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'dataProcess'])
            ->middleware($modulePermission('data-process'))
            ->name('index');
        Route::get('periods', [ModulePageController::class, 'dataProcessPeriods'])
            ->middleware('permission:data-process.periods.view')
            ->name('periods');
        Route::get('import', [ModulePageController::class, 'dataProcessImport'])
            ->middleware('permission:data-process.import.view')
            ->name('import');
        Route::get('backup', [ModulePageController::class, 'dataProcessBackup'])
            ->middleware('permission:data-process.backup.view')
            ->name('backup');
    });

    Route::prefix('reports')->name('reports.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'reports'])
            ->middleware($modulePermission('reports'))
            ->name('index');
        Route::get('sales', [ModulePageController::class, 'reportSales'])
            ->middleware('permission:reports.sales.view')
            ->name('sales');
        Route::get('payables-receivables', [ModulePageController::class, 'reportPayablesReceivables'])
            ->middleware('permission:reports.payables-receivables.view')
            ->name('payables-receivables');
        Route::get('inventory', [ModulePageController::class, 'reportInventory'])
            ->middleware('permission:reports.inventory.view')
            ->name('inventory');
        Route::get('profit-loss', [ModulePageController::class, 'reportProfitLoss'])
            ->middleware('permission:reports.profit-loss.view')
            ->name('profit-loss');
    });

    Route::prefix('settings')->name('settings.')->group(function () use ($modulePermission) {
        Route::get('/', [ModulePageController::class, 'settings'])
            ->middleware($modulePermission('settings'))
            ->name('index');

        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:settings.users.view')
            ->name('users.index');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:settings.users.create')
            ->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:settings.users.edit')
            ->name('users.update');
        Route::patch('users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->middleware('permission:settings.users.edit')
            ->name('users.reset-password');
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->middleware('permission:settings.users.edit')
            ->name('users.toggle-status');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:settings.roles.view')
            ->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:settings.roles.create')
            ->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:settings.roles.edit')
            ->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:settings.roles.edit')
            ->name('roles.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:settings.audit-logs.view')
            ->name('audit-logs.index');
        Route::get('audit-logs/export', [AuditLogController::class, 'export'])
            ->middleware('permission:settings.audit-logs.export')
            ->name('audit-logs.export');

        Route::get('general', [GeneralSettingController::class, 'index'])
            ->middleware('permission:settings.general.view')
            ->name('general');
        Route::post('general/company', [GeneralSettingController::class, 'updateCompany'])
            ->middleware('permission:settings.general.edit')
            ->name('general.company.update');
        Route::put('general/preferences', [GeneralSettingController::class, 'updateGeneral'])
            ->middleware('permission:settings.general.edit')
            ->name('general.preferences.update');
        Route::post('general/appearance', [GeneralSettingController::class, 'updateAppearance'])
            ->middleware('permission:settings.general.edit')
            ->name('general.appearance.update');

        Route::get('number-formats', [NumberFormatController::class, 'index'])
            ->middleware('permission:settings.number-formats.view')
            ->name('number-formats');
        Route::put('number-formats/{numberFormat}', [NumberFormatController::class, 'update'])
            ->middleware('permission:settings.number-formats.edit')
            ->name('number-formats.update');
    });
});

require __DIR__.'/auth.php';

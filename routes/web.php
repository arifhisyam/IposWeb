<?php

use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\CustomerGroupController;
use App\Http\Controllers\Master\ItemBulkPriceController;
use App\Http\Controllers\Master\ItemController;
use App\Http\Controllers\Master\SalesmanController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\MasterData\ReferenceController;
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
        Route::get('items', [ItemController::class, 'index'])
            ->middleware('permission:master-data.items.view')
            ->name('items');
        // Dipakai juga layar transaksi, jadi pembuat transaksi boleh mencari tanpa akses master item.
        Route::get('items/search', [ItemController::class, 'search'])
            ->middleware('permission:'.implode('|', [
                'master-data.items.view',
                'pos.view',
                'sales.orders.create',
                'sales.invoices.create',
                'sales.returns.create',
                'purchases.orders.create',
                'purchases.invoices.create',
                'purchases.returns.create',
                'inventory.opening.create',
                'inventory.in.create',
                'inventory.out.create',
                'inventory.opname.create',
                'inventory.transfer.create',
                'inventory.assembly.create',
            ]))
            ->name('items.search');
        Route::get('items/create', [ItemController::class, 'create'])
            ->middleware('permission:master-data.items.create')
            ->name('items.create');
        Route::post('items', [ItemController::class, 'store'])
            ->middleware('permission:master-data.items.create')
            ->name('items.store');
        Route::middleware('permission:master-data.items.bulk-price')->group(function () {
            Route::get('items/bulk-price', [ItemBulkPriceController::class, 'show'])
                ->name('items.bulk-price');
            Route::get('items/bulk-price/preview', [ItemBulkPriceController::class, 'preview'])
                ->name('items.bulk-price.preview');
            Route::post('items/bulk-price', [ItemBulkPriceController::class, 'apply'])
                ->name('items.bulk-price.apply');
        });
        Route::post('items/bulk-deactivate', [ItemController::class, 'bulkDeactivate'])
            ->middleware('permission:master-data.items.edit')
            ->name('items.bulk-deactivate');
        Route::middleware('permission:master-data.items.edit')->group(function () {
            Route::get('items/{item}/edit', [ItemController::class, 'edit'])
                ->whereNumber('item')
                ->name('items.edit');
            Route::put('items/{item}', [ItemController::class, 'update'])
                ->whereNumber('item')
                ->name('items.update');
            Route::delete('items/{item}', [ItemController::class, 'destroy'])
                ->whereNumber('item')
                ->name('items.destroy');
            Route::post('items/{item}/images', [ItemController::class, 'storeImage'])
                ->whereNumber('item')
                ->name('items.images.store');
            // scopeBindings: gambar milik item lain menghasilkan 404.
            Route::patch('items/{item}/images/{image}/primary', [ItemController::class, 'primaryImage'])
                ->whereNumber(['item', 'image'])
                ->scopeBindings()
                ->name('items.images.primary');
            Route::delete('items/{item}/images/{image}', [ItemController::class, 'destroyImage'])
                ->whereNumber(['item', 'image'])
                ->scopeBindings()
                ->name('items.images.destroy');
        });
        Route::get('suppliers', [SupplierController::class, 'index'])
            ->middleware('permission:master-data.suppliers.view')
            ->name('suppliers');
        Route::get('suppliers/create', [SupplierController::class, 'create'])
            ->middleware('permission:master-data.suppliers.create')
            ->name('suppliers.create');
        Route::post('suppliers', [SupplierController::class, 'store'])
            ->middleware('permission:master-data.suppliers.create')
            ->name('suppliers.store');
        Route::get('suppliers/print', [SupplierController::class, 'print'])
            ->middleware('permission:master-data.suppliers.view')
            ->name('suppliers.print');
        Route::get('suppliers/import-template', [SupplierController::class, 'importTemplate'])
            ->middleware('permission:master-data.suppliers.create')
            ->name('suppliers.import-template');
        Route::post('suppliers/import', [SupplierController::class, 'import'])
            ->middleware('permission:master-data.suppliers.create')
            ->name('suppliers.import');
        Route::post('suppliers/bulk-deactivate', [SupplierController::class, 'bulkDeactivate'])
            ->middleware('permission:master-data.suppliers.edit')
            ->name('suppliers.bulk-deactivate');
        Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
            ->whereNumber('supplier')
            ->middleware('permission:master-data.suppliers.edit')
            ->name('suppliers.edit');
        Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])
            ->whereNumber('supplier')
            ->middleware('permission:master-data.suppliers.edit')
            ->name('suppliers.update');
        Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->whereNumber('supplier')
            ->middleware('permission:master-data.suppliers.edit')
            ->name('suppliers.destroy');

        Route::get('customer-groups', [CustomerGroupController::class, 'index'])
            ->middleware('permission:master-data.customers.view')
            ->name('customer-groups.index');
        Route::post('customer-groups', [CustomerGroupController::class, 'store'])
            ->middleware('permission:master-data.customers.create')
            ->name('customer-groups.store');
        Route::put('customer-groups/{customerGroup}', [CustomerGroupController::class, 'update'])
            ->whereNumber('customerGroup')
            ->middleware('permission:master-data.customers.edit')
            ->name('customer-groups.update');
        Route::delete('customer-groups/{customerGroup}', [CustomerGroupController::class, 'destroy'])
            ->whereNumber('customerGroup')
            ->middleware('permission:master-data.customers.edit')
            ->name('customer-groups.destroy');

        Route::get('customers', [CustomerController::class, 'index'])
            ->middleware('permission:master-data.customers.view')
            ->name('customers');
        Route::get('customers/create', [CustomerController::class, 'create'])
            ->middleware('permission:master-data.customers.create')
            ->name('customers.create');
        Route::post('customers', [CustomerController::class, 'store'])
            ->middleware('permission:master-data.customers.create')
            ->name('customers.store');
        Route::get('customers/print', [CustomerController::class, 'print'])
            ->middleware('permission:master-data.customers.view')
            ->name('customers.print');
        Route::get('customers/import-template', [CustomerController::class, 'importTemplate'])
            ->middleware('permission:master-data.customers.create')
            ->name('customers.import-template');
        Route::post('customers/import', [CustomerController::class, 'import'])
            ->middleware('permission:master-data.customers.create')
            ->name('customers.import');
        Route::post('customers/bulk-deactivate', [CustomerController::class, 'bulkDeactivate'])
            ->middleware('permission:master-data.customers.edit')
            ->name('customers.bulk-deactivate');
        Route::post('customers/bulk-group', [CustomerController::class, 'bulkGroup'])
            ->middleware('permission:master-data.customers.edit')
            ->name('customers.bulk-group');
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])
            ->whereNumber('customer')
            ->middleware('permission:master-data.customers.edit')
            ->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])
            ->whereNumber('customer')
            ->middleware('permission:master-data.customers.edit')
            ->name('customers.update');
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])
            ->whereNumber('customer')
            ->middleware('permission:master-data.customers.edit')
            ->name('customers.destroy');

        Route::get('salesmen', [SalesmanController::class, 'index'])
            ->middleware('permission:master-data.salesmen.view')
            ->name('salesmen');
        Route::post('salesmen', [SalesmanController::class, 'store'])
            ->middleware('permission:master-data.salesmen.create')
            ->name('salesmen.store');
        Route::post('salesmen/bulk-deactivate', [SalesmanController::class, 'bulkDeactivate'])
            ->middleware('permission:master-data.salesmen.edit')
            ->name('salesmen.bulk-deactivate');
        Route::put('salesmen/{salesman}', [SalesmanController::class, 'update'])
            ->whereNumber('salesman')
            ->middleware('permission:master-data.salesmen.edit')
            ->name('salesmen.update');
        Route::delete('salesmen/{salesman}', [SalesmanController::class, 'destroy'])
            ->whereNumber('salesman')
            ->middleware('permission:master-data.salesmen.edit')
            ->name('salesmen.destroy');
        Route::get('references', [ReferenceController::class, 'index'])
            ->middleware('permission:master-data.references.view')
            ->name('references');
        Route::post('references/{type}', [ReferenceController::class, 'store'])
            ->middleware('permission:master-data.references.create')
            ->name('references.store');
        Route::put('references/{type}/{id}', [ReferenceController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:master-data.references.edit')
            ->name('references.update');
        Route::patch('references/{type}/{id}/toggle-status', [ReferenceController::class, 'toggleStatus'])
            ->whereNumber('id')
            ->middleware('permission:master-data.references.edit')
            ->name('references.toggle-status');
        Route::delete('references/{type}/{id}', [ReferenceController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('permission:master-data.references.edit')
            ->name('references.destroy');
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

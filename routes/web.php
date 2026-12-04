<?php

use App\Http\Controllers\{AccountController, AttendanceController, AuthController, ClosingController, CustomerController, DashboardController,
    InventoryController, ProviderController, ReportController, ResourceController, SettingsController, TransactionController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [DashboardController::class, 'search'])->name('search');
    Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications');
    Route::get('/api/customers', [DashboardController::class, 'customerApi'])->name('api.customers');

    // Transactions & billing
    Route::middleware('perm:transactions')->group(function () {
        Route::resource('transactions', TransactionController::class)->except([]);
        Route::post('transactions/bulk', [TransactionController::class, 'bulk'])->name('transactions.bulk');
        Route::post('transactions/{transaction}/pay', [TransactionController::class, 'pay'])->name('transactions.pay');
        Route::post('transactions/{transaction}/use-advance', [TransactionController::class, 'useAdvance'])->name('transactions.advance');
        Route::post('transactions/{transaction}/status', [TransactionController::class, 'status'])->name('transactions.status');
        Route::post('transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])->name('transactions.cancel');
        Route::post('transactions/{transaction}/refund', [TransactionController::class, 'refund'])->name('transactions.refund');
        Route::post('transactions/{transaction}/attach', [TransactionController::class, 'attach'])->name('transactions.attach');
        Route::get('transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');
        Route::delete('attachments/{attachment}', [TransactionController::class, 'removeAttachment'])->name('attachments.destroy');
    });

    // Customers
    Route::middleware('perm:customers')->group(function () {
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::post('customers/{customer}/collect', [CustomerController::class, 'collect'])->name('customers.collect');
        Route::post('customers/{customer}/advance', [CustomerController::class, 'advance'])->name('customers.advance');
        Route::post('customers/{customer}/attach', [CustomerController::class, 'attach'])->name('customers.attach');
        Route::post('customers/{customer}/note', [CustomerController::class, 'note'])->name('customers.note');
    });

    // Finance
    Route::middleware('perm:finance')->group(function () {
        Route::get('accounts/transfer', [AccountController::class, 'transferForm'])->name('accounts.transfer');
        Route::post('accounts/transfer', [AccountController::class, 'transfer'])->name('accounts.transfer.store');
        Route::post('accounts/manual', [AccountController::class, 'manual'])->name('accounts.manual');
        Route::get('accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
    });

    // Providers
    Route::middleware('perm:providers')->group(function () {
        Route::get('providers/{provider}', [ProviderController::class, 'show'])->name('providers.show');
        Route::post('providers/{provider}/recharge', [ProviderController::class, 'recharge'])->name('providers.recharge');
        Route::post('providers/{provider}/adjust', [ProviderController::class, 'adjust'])->name('providers.adjust');
    });

    // Inventory / purchases
    Route::middleware('perm:inventory')->group(function () {
        Route::get('purchases', [InventoryController::class, 'purchases'])->name('purchases.index');
        Route::get('purchases/create', [InventoryController::class, 'purchaseCreate'])->name('purchases.create');
        Route::post('purchases', [InventoryController::class, 'purchaseStore'])->name('purchases.store');
        Route::delete('purchases/{purchase}', [InventoryController::class, 'purchaseDestroy'])->name('purchases.destroy');
        Route::get('products/{product}/stock', [InventoryController::class, 'stock'])->name('products.stock');
        Route::post('products/{product}/stock', [InventoryController::class, 'stockMove'])->name('products.stock.move');
    });

    // Employees
    Route::middleware('perm:employees')->group(function () {
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'save'])->name('attendance.save');
    });

    // Daily closing
    Route::middleware('perm:closing')->group(function () {
        Route::get('closing', [ClosingController::class, 'index'])->name('closing.index');
        Route::post('closing', [ClosingController::class, 'store'])->name('closing.store');
        Route::get('closing/{closing}', [ClosingController::class, 'show'])->name('closing.show');
        Route::delete('closing/{closing}', [ClosingController::class, 'reopen'])->name('closing.reopen');
    });

    // Reports
    Route::middleware('perm:reports')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{type}', [ReportController::class, 'show'])->name('reports.show');
    });

    // Settings & backup
    Route::middleware('perm:settings')->group(function () {
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingsController::class, 'save'])->name('settings.save');
        Route::get('settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');
        Route::get('settings/backup/{file}', [SettingsController::class, 'download'])->name('settings.download');
        Route::post('settings/restore', [SettingsController::class, 'restore'])->name('settings.restore');
    });

    // Generic master-data CRUD
    Route::prefix('r/{res}')->name('res.')->group(function () {
        Route::get('/', [ResourceController::class, 'index'])->name('index');
        Route::get('create', [ResourceController::class, 'create'])->name('create');
        Route::post('/', [ResourceController::class, 'store'])->name('store');
        Route::post('bulk', [ResourceController::class, 'bulk'])->name('bulk');
        Route::get('trash', [ResourceController::class, 'trash'])->name('trash');
        Route::post('{id}/restore', [ResourceController::class, 'restore'])->name('restore');
        Route::get('{id}/edit', [ResourceController::class, 'edit'])->name('edit');
        Route::put('{id}', [ResourceController::class, 'update'])->name('update');
        Route::delete('{id}', [ResourceController::class, 'destroy'])->name('destroy');
    });
});

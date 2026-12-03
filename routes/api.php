<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\FinanceController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\MeasurementController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProductionController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SupplierController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── Public Auth Routes ───────────────────────────────────────────────────────
Route::prefix('v1/auth')->name('api.v1.auth.')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login',    [AuthController::class, 'login'])->name('login')
         ->middleware('throttle:10,1');
});

// ─── Public Plans (unauthenticated) ──────────────────────────────────────────
Route::get('v1/subscriptions/plans', [SubscriptionController::class, 'plans'])->name('api.v1.plans');

// ─── Authenticated Routes ─────────────────────────────────────────────────────
Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'locale'])->group(function () {

    // Auth
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get('me',            [AuthController::class, 'me'])->name('me');
        Route::post('logout',       [AuthController::class, 'logout'])->name('logout');
        Route::post('locale',       [AuthController::class, 'switchLocale'])->name('locale');
    });

    // Organizations
    Route::prefix('organizations')->name('organizations.')->group(function () {
        Route::get('/',       [OrganizationController::class, 'index'])->name('index');
        Route::get('{org}',   [OrganizationController::class, 'show'])->name('show');
        Route::put('{org}',   [OrganizationController::class, 'update'])->name('update');
        Route::get('{org}/stats', [OrganizationController::class, 'stats'])->name('stats');
    });

    // ─── Tenant-Scoped Routes (require SetActiveTenant + CheckSubscriptionStatus) ───
    Route::middleware(['tenant', 'subscription'])->group(function () {

        // Permissions (read-only for org users)
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');

        // Roles (dynamic RBAC)
        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/',              [RoleController::class, 'index'])->name('index');
            Route::post('/',             [RoleController::class, 'store'])->name('store')
                 ->middleware('permission:roles.create');
            Route::get('{role}',         [RoleController::class, 'show'])->name('show');
            Route::put('{role}',         [RoleController::class, 'update'])->name('update')
                 ->middleware('permission:roles.update');
            Route::delete('{role}',      [RoleController::class, 'destroy'])->name('destroy')
                 ->middleware('permission:roles.delete');
            Route::post('{role}/assign', [RoleController::class, 'assign'])->name('assign')
                 ->middleware('permission:roles.assign');
        });

        // Customers
        Route::prefix('customers')->name('customers.')->middleware('permission:customers.view')->group(function () {
            Route::get('/',                      [CustomerController::class, 'index'])->name('index');
            Route::post('/', [CustomerController::class, 'store'])->name('store')
                 ->middleware('permission:customers.create');
            Route::get('{customer}',             [CustomerController::class, 'show'])->name('show');
            Route::put('{customer}',             [CustomerController::class, 'update'])->name('update')
                 ->middleware('permission:customers.update');
            Route::delete('{customer}',          [CustomerController::class, 'destroy'])->name('destroy')
                 ->middleware('permission:customers.delete');
            Route::get('{customer}/timeline',    [CustomerController::class, 'timeline'])->name('timeline');
        });

        // Measurements
        Route::prefix('measurements')->name('measurements.')->middleware('permission:measurements.view')->group(function () {
            Route::get('templates',                [MeasurementController::class, 'templates'])->name('templates');
            Route::post('templates',               [MeasurementController::class, 'createTemplate'])->name('templates.store')
                 ->middleware('permission:measurements.manage_templates');
            Route::get('customers/{customer}',     [MeasurementController::class, 'customerMeasurements'])->name('customer');
            Route::post('customers/{customer}',    [MeasurementController::class, 'recordMeasurement'])->name('record')
                 ->middleware('permission:measurements.create');
            Route::get('compare/{old}/{new}',      [MeasurementController::class, 'compareMeasurements'])->name('compare');
        });

        // Orders
        Route::prefix('orders')->name('orders.')->middleware('permission:orders.view')->group(function () {
            Route::get('/',              [OrderController::class, 'index'])->name('index');
            Route::post('/',             [OrderController::class, 'store'])->name('store')
                 ->middleware('permission:orders.create');
            Route::get('{order}',        [OrderController::class, 'show'])->name('show');
            Route::put('{order}',        [OrderController::class, 'update'])->name('update')
                 ->middleware('permission:orders.update');
            Route::post('{order}/status',[OrderController::class, 'updateStatus'])->name('status')
                 ->middleware('permission:orders.approve');
            Route::get('{order}/history',[OrderController::class, 'history'])->name('history');
        });

        // Finance
        Route::prefix('finance')->name('finance.')->middleware('permission:finance.view')->group(function () {
            Route::get('accounts',          [FinanceController::class, 'accounts'])->name('accounts');
            Route::get('transactions',      [FinanceController::class, 'transactions'])->name('transactions');
            Route::post('transactions',     [FinanceController::class, 'storeTransaction'])->name('transactions.store')
                 ->middleware('permission:finance.create_transaction');
            Route::post('transactions/{tx}/reverse', [FinanceController::class, 'reverseTransaction'])->name('transactions.reverse')
                 ->middleware('permission:finance.reverse_transaction');
            Route::get('summary',           [FinanceController::class, 'summary'])->name('summary')
                 ->middleware('permission:finance.view_reports');
        });

        // Inventory
        Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory.view')->group(function () {
            Route::get('/',                       [InventoryController::class, 'index'])->name('index');
            Route::post('/',                      [InventoryController::class, 'store'])->name('store')
                 ->middleware('permission:inventory.create');
            Route::post('{item}/adjust',          [InventoryController::class, 'adjust'])->name('adjust')
                 ->middleware('permission:inventory.adjust');
            Route::post('{item}/transfer',        [InventoryController::class, 'transfer'])->name('transfer')
                 ->middleware('permission:inventory.transfer');
            Route::get('{item}/movements',        [InventoryController::class, 'movements'])->name('movements');
        });

        // Reports
        Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
            Route::get('dashboard',   [ReportController::class, 'dashboard'])->name('dashboard');
            Route::get('production',  [ReportController::class, 'production'])->name('production')
                 ->middleware('permission:reports.production');
        });

        // Subscriptions (org-level)
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('current',                    [SubscriptionController::class, 'current'])->name('current');
            Route::post('subscribe',                 [SubscriptionController::class, 'subscribe'])->name('subscribe');
            Route::post('payment-proof',             [SubscriptionController::class, 'uploadProof'])->name('proof');
        });

        // Shops & Branches
        Route::prefix('shops')->name('shops.')->group(function () {
            Route::get('/',          [ShopController::class, 'index'])->name('index');
            Route::post('/',         [ShopController::class, 'store'])->name('store');
            Route::get('{shop}',     [ShopController::class, 'show'])->name('show');
            Route::put('{shop}',     [ShopController::class, 'update'])->name('update');
            Route::delete('{shop}',  [ShopController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/',            [BranchController::class, 'index'])->name('index');
            Route::post('/',           [BranchController::class, 'store'])->name('store');
            Route::get('{branch}',     [BranchController::class, 'show'])->name('show');
            Route::put('{branch}',     [BranchController::class, 'update'])->name('update');
            Route::delete('{branch}',  [BranchController::class, 'destroy'])->name('destroy');
        });

        // Employees
        Route::prefix('employees')->name('employees.')->middleware('permission:employees.view')->group(function () {
            Route::get('/',              [EmployeeController::class, 'index'])->name('index');
            Route::post('/',             [EmployeeController::class, 'store'])->name('store')
                 ->middleware('permission:employees.create');
            Route::get('{employee}',     [EmployeeController::class, 'show'])->name('show');
            Route::put('{employee}',     [EmployeeController::class, 'update'])->name('update')
                 ->middleware('permission:employees.update');
        });

        // Services & Pricing
        Route::prefix('services')->name('services.')->group(function () {
            Route::get('/',                    [ServiceController::class, 'index'])->name('index');
            Route::post('/',                   [ServiceController::class, 'store'])->name('store');
            Route::put('{service}',            [ServiceController::class, 'update'])->name('update');
            Route::post('{service}/prices',    [ServiceController::class, 'setPrice'])->name('prices');
        });

        // Production Tasks
        Route::prefix('production')->name('production.')->middleware('permission:production.view')->group(function () {
            Route::get('/',                    [ProductionController::class, 'index'])->name('index');
            Route::post('{task}/assign',       [ProductionController::class, 'assign'])->name('assign')
                 ->middleware('permission:production.assign');
            Route::post('{task}/status',       [ProductionController::class, 'updateStatus'])->name('status')
                 ->middleware('permission:production.update_status');
        });

        // Suppliers & Purchases
        Route::prefix('suppliers')->name('suppliers.')->group(function () {
            Route::get('/',              [SupplierController::class, 'index'])->name('index');
            Route::post('/',             [SupplierController::class, 'store'])->name('store');
            Route::get('{supplier}',     [SupplierController::class, 'show'])->name('show');
            Route::put('{supplier}',     [SupplierController::class, 'update'])->name('update');
        });

        Route::prefix('purchases')->name('purchases.')->group(function () {
            Route::get('/',              [PurchaseController::class, 'index'])->name('index');
            Route::post('/',             [PurchaseController::class, 'store'])->name('store');
            Route::get('{purchase}',     [PurchaseController::class, 'show'])->name('show');
        });
    });

    // ─── Super Admin Only Routes ───────────────────────────────────────────────
    Route::middleware(['super_admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('subscriptions/pending',                              [SubscriptionController::class, 'pendingPayments'])->name('subscriptions.pending');
        Route::post('subscriptions/payments/{payment}/approve',          [SubscriptionController::class, 'approve'])->name('subscriptions.approve');
        Route::post('subscriptions/payments/{payment}/reject',           [SubscriptionController::class, 'reject'])->name('subscriptions.reject');
        Route::post('organizations/{org}/suspend',                       [SubscriptionController::class, 'suspend'])->name('organizations.suspend');
        Route::post('organizations/{org}/reactivate',                    [SubscriptionController::class, 'reactivate'])->name('organizations.reactivate');
        Route::get('reports/dashboard',                                  [ReportController::class, 'dashboard'])->name('reports.dashboard');
    });
});

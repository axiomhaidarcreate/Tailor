<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard\OrganizationDashboard;
use App\Livewire\Dashboard\SuperAdminDashboard;
use App\Livewire\Orders\OrderList;
use App\Livewire\Orders\OrderCreate;
use App\Livewire\Orders\OrderDetail;
use App\Livewire\Customers\CustomerList;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\CustomerDetail;
use App\Livewire\Measurements\MeasurementList;
use App\Livewire\Measurements\MeasurementRecorder;
use App\Livewire\Measurements\TemplateManager;
use App\Livewire\Production\ProductionBoard;
use App\Livewire\Finance\TransactionList;
use App\Livewire\Finance\TransactionForm;
use App\Livewire\Inventory\ItemList;
use App\Livewire\Subscriptions\SubscriptionPage;
use App\Livewire\Admin\PendingPayments;
use App\Livewire\Admin\OrganizationList;
use App\Livewire\Admin\PlanManager;
use App\Livewire\Roles\RoleManager;
use App\Livewire\Employees\EmployeeList;
use App\Livewire\Reports\ReportsDashboard;
use App\Livewire\Settings\OrganizationSettings;

// ─── Guest Routes ─────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

// ─── Authenticated Routes ─────────────────────────────────────────────────────
Route::middleware(['auth', 'locale'])->group(function () {

    // Dashboard
    Route::get('/', function () {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', OrganizationDashboard::class)
        ->name('dashboard')
        ->middleware(['tenant', 'subscription']);

    // ─── Orders ───────────────────────────────────────────────────────────────
    Route::prefix('orders')->name('orders.')->middleware(['tenant', 'subscription'])->group(function () {
        Route::get('/', OrderList::class)->name('index');
        Route::get('/create', OrderCreate::class)->name('create');
        Route::get('/{order}', OrderDetail::class)->name('show');
    });

    // ─── Customers ────────────────────────────────────────────────────────────
    Route::prefix('customers')->name('customers.')->middleware(['tenant', 'subscription'])->group(function () {
        Route::get('/', CustomerList::class)->name('index');
        Route::get('/create', CustomerForm::class)->name('create');
        Route::get('/{customer}/edit', CustomerForm::class)->name('edit');
        Route::get('/{customer}', CustomerDetail::class)->name('show');
    });

    // ─── Measurements ─────────────────────────────────────────────────────────
    Route::prefix('measurements')->name('measurements.')->middleware(['tenant', 'subscription'])->group(function () {
        Route::get('/', MeasurementList::class)->name('index');
        Route::get('/templates', TemplateManager::class)->name('templates');
        Route::get('/{customer}', MeasurementRecorder::class)->name('record');
    });

    // ─── Production ───────────────────────────────────────────────────────────
    Route::get('/production', ProductionBoard::class)
        ->name('production.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Finance ──────────────────────────────────────────────────────────────
    Route::prefix('finance')->name('finance.')->middleware(['tenant', 'subscription'])->group(function () {
        Route::get('/', TransactionList::class)->name('index');
        Route::get('/create', TransactionForm::class)->name('create');
    });

    // ─── Inventory ────────────────────────────────────────────────────────────
    Route::get('/inventory', ItemList::class)
        ->name('inventory.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Reports ──────────────────────────────────────────────────────────────
    Route::get('/reports', ReportsDashboard::class)
        ->name('reports.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Roles & Permissions ─────────────────────────────────────────────────
    Route::get('/roles', RoleManager::class)
        ->name('roles.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Employees ────────────────────────────────────────────────────────────
    Route::get('/employees', EmployeeList::class)
        ->name('employees.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Subscription ─────────────────────────────────────────────────────────
    Route::get('/subscription', SubscriptionPage::class)
        ->name('subscription.index')
        ->middleware('tenant');

    // ─── Settings ─────────────────────────────────────────────────────────────
    Route::get('/settings', OrganizationSettings::class)
        ->name('settings.index')
        ->middleware(['tenant', 'subscription']);

    // ─── Super Admin Panel ────────────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->middleware('super_admin')->group(function () {
        Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');
        Route::get('/subscriptions', PendingPayments::class)->name('subscriptions');
        Route::get('/organizations', OrganizationList::class)->name('organizations');
        Route::get('/plans', PlanManager::class)->name('plans');
        Route::post('/switch-organization', function (\Illuminate\Http\Request $request) {
            $orgId = (int) $request->input('organization_id');
            if ($orgId && \App\Models\Organization::withoutGlobalScopes()->where('id', $orgId)->exists()) {
                $request->session()->put('active_organization_id', $orgId);
            }
            return redirect()->route('dashboard');
        })->name('switch-organization');
    });

    // ─── Locale Switch ────────────────────────────────────────────────────────
    Route::post('/locale/{locale}', function ($locale) {
        if (in_array($locale, ['ar', 'en'])) {
            session(['locale' => $locale]);
            if (auth()->check()) {
                auth()->user()->update(['language' => $locale]);
            }
        }
        return back();
    })->name('locale.switch');

    // ─── Logout ───────────────────────────────────────────────────────────────
    Route::post('/logout', function () {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');
});

<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * All system permissions.
     * Format: module.action
     */
    private array $permissions = [
        // Organizations
        'organizations.view',
        'organizations.create',
        'organizations.update',
        'organizations.delete',
        'organizations.manage',

        // Shops
        'shops.view',
        'shops.create',
        'shops.update',
        'shops.delete',

        // Branches
        'branches.view',
        'branches.create',
        'branches.update',
        'branches.delete',

        // Employees
        'employees.view',
        'employees.create',
        'employees.update',
        'employees.delete',
        'employees.manage',

        // Roles & Permissions
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'roles.assign',

        // Customers
        'customers.view',
        'customers.create',
        'customers.update',
        'customers.delete',
        'customers.export',

        // Measurements
        'measurements.view',
        'measurements.create',
        'measurements.update',
        'measurements.delete',
        'measurements.manage_templates',

        // Orders
        'orders.view',
        'orders.create',
        'orders.update',
        'orders.delete',
        'orders.approve',
        'orders.cancel',
        'orders.export',
        'orders.print',
        'orders.assign_tailor',

        // Production
        'production.view',
        'production.assign',
        'production.update_status',
        'production.view_all',

        // Services
        'services.view',
        'services.create',
        'services.update',
        'services.delete',
        'services.manage_prices',

        // Finance
        'finance.view',
        'finance.view_reports',
        'finance.create_transaction',
        'finance.approve_transaction',
        'finance.reverse_transaction',
        'finance.manage_accounts',
        'finance.export',

        // Expenses
        'expenses.view',
        'expenses.create',
        'expenses.update',
        'expenses.delete',

        // Inventory
        'inventory.view',
        'inventory.create',
        'inventory.update',
        'inventory.delete',
        'inventory.transfer',
        'inventory.adjust',

        // Suppliers
        'suppliers.view',
        'suppliers.create',
        'suppliers.update',
        'suppliers.delete',

        // Reports
        'reports.view',
        'reports.export',
        'reports.financial',
        'reports.production',
        'reports.customers',

        // Subscriptions (platform level)
        'subscriptions.manage',
        'subscriptions.view',
        'subscriptions.approve_payment',

        // Settings
        'settings.view',
        'settings.update',

        // Audit
        'audit.view',
    ];

    public function run(): void
    {
        foreach ($this->permissions as $name) {
            [$module, $action] = explode('.', $name, 2);

            Permission::firstOrCreate(
                ['name' => $name],
                [
                    'module'      => $module,
                    'action'      => $action,
                    'guard_name'  => 'web',
                    'description' => ucfirst($action) . ' ' . $module,
                ]
            );
        }

        $this->command->info('✅ ' . count($this->permissions) . ' permissions seeded.');
    }
}

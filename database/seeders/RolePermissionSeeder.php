<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // POS permissions
            'pos.create_sale',
            'pos.view_sales',
            'pos.view_today_sales',
            
            // Product permissions
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
            
            // Inventory permissions
            'inventory.view',
            'inventory.adjust_stock',
            'inventory.view_movements',
            'inventory.bulk_adjust',
            
            // Accounting permissions
            'accounting.view_reports',
            'accounting.create_journal',
            'accounting.view_ledger',
            'accounting.trial_balance',
            
            // Reports permissions
            'reports.sales',
            'reports.inventory',
            'reports.profit_loss',
            'reports.export',
            
            // User management permissions
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            
            // System permissions
            'system.settings',
            'system.backup',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        
        // Admin role - full access
        $admin = Role::create(['name' => 'admin']);
        $admin->givePermissionTo(Permission::all());

        // Manager role - most permissions except user management
        $manager = Role::create(['name' => 'manager']);
        $manager->givePermissionTo([
            'pos.create_sale',
            'pos.view_sales',
            'pos.view_today_sales',
            'products.view',
            'products.create',
            'products.edit',
            'inventory.view',
            'inventory.adjust_stock',
            'inventory.view_movements',
            'inventory.bulk_adjust',
            'accounting.view_reports',
            'accounting.view_ledger',
            'accounting.trial_balance',
            'reports.sales',
            'reports.inventory',
            'reports.profit_loss',
            'reports.export',
        ]);

        // Cashier role - POS and basic product access
        $cashier = Role::create(['name' => 'cashier']);
        $cashier->givePermissionTo([
            'pos.create_sale',
            'pos.view_today_sales',
            'products.view',
        ]);

        // Accountant role - accounting and reports
        $accountant = Role::create(['name' => 'accountant']);
        $accountant->givePermissionTo([
            'accounting.view_reports',
            'accounting.create_journal',
            'accounting.view_ledger',
            'accounting.trial_balance',
            'reports.sales',
            'reports.inventory',
            'reports.profit_loss',
            'reports.export',
        ]);
    }
}

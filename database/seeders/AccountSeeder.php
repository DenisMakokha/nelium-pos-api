<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // Assets
            ['code' => '1001', 'name' => 'Cash', 'type' => 'asset', 'subtype' => 'current_asset'],
            ['code' => '1002', 'name' => 'Inventory', 'type' => 'asset', 'subtype' => 'current_asset'],
            ['code' => '1003', 'name' => 'Accounts Receivable', 'type' => 'asset', 'subtype' => 'current_asset'],
            ['code' => '1100', 'name' => 'Equipment', 'type' => 'asset', 'subtype' => 'fixed_asset'],
            ['code' => '1101', 'name' => 'Furniture & Fixtures', 'type' => 'asset', 'subtype' => 'fixed_asset'],

            // Liabilities
            ['code' => '2001', 'name' => 'Tax Payable', 'type' => 'liability', 'subtype' => 'current_liability'],
            ['code' => '2002', 'name' => 'Accounts Payable', 'type' => 'liability', 'subtype' => 'current_liability'],
            ['code' => '2100', 'name' => 'Long Term Debt', 'type' => 'liability', 'subtype' => 'long_term_liability'],

            // Equity
            ['code' => '3001', 'name' => 'Owner\'s Equity', 'type' => 'equity', 'subtype' => 'equity'],
            ['code' => '3002', 'name' => 'Retained Earnings', 'type' => 'equity', 'subtype' => 'equity'],

            // Revenue
            ['code' => '4001', 'name' => 'Sales Revenue', 'type' => 'revenue', 'subtype' => 'sales_revenue'],
            ['code' => '4002', 'name' => 'Other Revenue', 'type' => 'revenue', 'subtype' => 'other_revenue'],

            // Expenses
            ['code' => '5001', 'name' => 'Cost of Goods Sold', 'type' => 'expense', 'subtype' => 'cost_of_goods_sold'],
            ['code' => '5100', 'name' => 'Rent Expense', 'type' => 'expense', 'subtype' => 'operating_expense'],
            ['code' => '5101', 'name' => 'Utilities Expense', 'type' => 'expense', 'subtype' => 'operating_expense'],
            ['code' => '5102', 'name' => 'Salaries Expense', 'type' => 'expense', 'subtype' => 'operating_expense'],
            ['code' => '5103', 'name' => 'Marketing Expense', 'type' => 'expense', 'subtype' => 'operating_expense'],
            ['code' => '5200', 'name' => 'Interest Expense', 'type' => 'expense', 'subtype' => 'other_expense'],
        ];

        foreach ($accounts as $account) {
            Account::create($account);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@nelium.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        // Create manager user
        $manager = User::create([
            'name' => 'Store Manager',
            'email' => 'manager@nelium.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $manager->assignRole('manager');

        // Create cashier user
        $cashier = User::create([
            'name' => 'Cashier One',
            'email' => 'cashier@nelium.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $cashier->assignRole('cashier');

        // Create accountant user
        $accountant = User::create([
            'name' => 'Company Accountant',
            'email' => 'accountant@nelium.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $accountant->assignRole('accountant');
    }
}

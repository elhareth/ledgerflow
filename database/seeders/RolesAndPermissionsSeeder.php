<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles
        $adminRole = Role::create(['name' => 'Administrator']);
        $salesRole = Role::create(['name' => 'Sales User']);
        $inventoryRole = Role::create(['name' => 'Inventory User']);

        // Define generic permissions based on scope for later use (or we can just use roles directly for authorization)
        // For the MVP, Role-based gates are sufficient as per PROJECT_SPEC "If the existing project already has a role package... otherwise implement the smallest safe role/policy solution."

        // Create initial users for each role
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'locale' => 'en',
            ]
        );
        $admin->assignRole($adminRole);

        $sales = User::firstOrCreate(
            ['email' => 'sales@example.com'],
            [
                'name' => 'Sales User',
                'username' => 'sales_user',
                'password' => Hash::make('password'),
                'locale' => 'en',
            ]
        );
        $sales->assignRole($salesRole);

        $inventory = User::firstOrCreate(
            ['email' => 'inventory@example.com'],
            [
                'name' => 'Inventory User',
                'username' => 'inventory_user',
                'password' => Hash::make('password'),
                'locale' => 'en',
            ]
        );
        $inventory->assignRole($inventoryRole);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $all = ['sales', 'inventory', 'purchases', 'customers', 'banking', 'reports', 'settings'];

        foreach ($all as $name) {
            Permission::findOrCreate($name);
        }

        Role::findOrCreate('owner')->syncPermissions($all);
        Role::findOrCreate('pharmacist')->syncPermissions(['sales', 'inventory', 'purchases', 'customers']);
        Role::findOrCreate('cashier')->syncPermissions(['sales', 'customers', 'banking']);
    }
}

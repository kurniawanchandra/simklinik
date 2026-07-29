<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view dashboard',
            'create revenue', 'view revenue', 'post revenue', 'void revenue',
            'create expense', 'view expense', 'post expense', 'void expense',
            'create petty cash', 'approve petty cash', 'reject petty cash', 'disburse petty cash',
            'manage employees', 'view employees',
            'generate payroll', 'finalize payroll', 'view payroll',
            'view accounting', 'view reports', 'manage coa',
            'manage users', 'manage roles',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $roles = [
            'super_admin' => $permissions,
            'manager' => [
                'view dashboard', 'view revenue', 'view expense', 'view employees',
                'view payroll', 'view accounting', 'view reports',
                'approve petty cash', 'reject petty cash',
            ],
            'finance_staff' => [
                'view dashboard', 'create revenue', 'view revenue', 'post revenue',
                'create expense', 'view expense', 'post expense',
                'create petty cash', 'view accounting',
            ],
            'hr_staff' => [
                'view dashboard', 'manage employees', 'view employees',
                'generate payroll', 'finalize payroll', 'view payroll',
            ],
            'cashier' => [
                'view dashboard', 'create revenue', 'view revenue',
                'create petty cash', 'disburse petty cash',
            ],
            'doctor' => ['view dashboard', 'view payroll'],
            'employee' => ['view dashboard', 'view payroll'],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $role->syncPermissions($rolePermissions);
        }
    }
}

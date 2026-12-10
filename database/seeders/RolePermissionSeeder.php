<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $grants = [
            'Sales' => ['dashboard.view', 'customers.view', 'customers.manage', 'leads.view', 'leads.manage_assigned', 'orders.view', 'orders.submit', 'documents.view', 'documents.upload', 'reports.view'],
            'Accounting' => ['dashboard.view', 'orders.view', 'accounting.review', 'documents.view', 'reports.view'],
            'Admin' => ['dashboard.view', 'customers.view', 'customers.manage', 'leads.view', 'leads.manage_all', 'leads.manage_assigned', 'products.view', 'products.manage', 'orders.view', 'documents.view', 'documents.upload', 'documents.approve', 'reports.view', 'employees.manage', 'audit.view', 'settings.manage', 'imports.manage'],
            'Manager' => ['dashboard.view', 'customers.view', 'customers.manage', 'leads.view', 'leads.manage_all', 'leads.manage_assigned', 'products.view', 'products.manage', 'orders.view', 'orders.approve', 'documents.view', 'documents.upload', 'documents.approve', 'reports.view', 'employees.manage', 'audit.view'],
            'IT Admin' => ['dashboard.view', 'customers.view', 'leads.view', 'products.view', 'orders.view', 'documents.view', 'reports.view', 'employees.manage', 'audit.view', 'settings.manage', 'imports.manage'],
        ];

        foreach ($grants as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $permissionIds = collect($permissions)
                ->map(fn (string $name) => Permission::firstOrCreate(['name' => $name])->id);
            $role->permissions()->sync($permissionIds);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MenuPermission;
use App\Models\MenuActionPermission;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $menuPermissions = [
            ['menu_name' => 'Dashboard', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Properties', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Tenants', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Users', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['menu_name' => 'Collections', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Taxes', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Agreements', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Reports', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Reminders', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['menu_name' => 'Permissions', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
        ];

        $actionPermissions = [
            ['action_name' => 'Add Property', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Edit Property', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Delete Property', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Add Tenant', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Edit Tenant', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Delete Tenant', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Add Collection', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Edit Collection', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Delete Collection', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Receive Payment', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Add Tax', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Edit Tax', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
            ['action_name' => 'Add User', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Edit User', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Delete User', 'admin_permission' => 1, 'manager_permission' => 0, 'user_permission' => 0],
            ['action_name' => 'Export Reports', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 1],
            ['action_name' => 'Send Reminders', 'admin_permission' => 1, 'manager_permission' => 1, 'user_permission' => 0],
        ];

        foreach ($menuPermissions as $perm) {
            MenuPermission::create(array_merge($perm, ['created_by' => 1]));
        }

        foreach ($actionPermissions as $perm) {
            MenuActionPermission::create(array_merge($perm, ['created_by' => 1]));
        }
    }
}
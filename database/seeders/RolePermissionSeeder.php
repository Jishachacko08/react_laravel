<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Insert roles
        $roles = [
            ['id' => 1, 'name' => 'admin', 'description' => 'Administrator with full access', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'property_manager', 'description' => 'Manages properties and tenants', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'user', 'description' => 'Standard user with limited access', 'created_at' => now(), 'updated_at' => now()],
        ];
        DB::table('roles')->insert($roles);

        // Insert permissions
        $permissions = [
            ['name' => 'view_dashboard', 'description' => 'View dashboard'],
            ['name' => 'view_properties', 'description' => 'View properties'],
            ['name' => 'manage_properties', 'description' => 'Create, update, delete properties'],
            ['name' => 'view_tenants', 'description' => 'View tenants'],
            ['name' => 'manage_tenants', 'description' => 'Create, update, delete tenants'],
            ['name' => 'view_users', 'description' => 'View users'],
            ['name' => 'manage_users', 'description' => 'Create, update, delete users'],
            ['name' => 'view_collections', 'description' => 'View collections'],
            ['name' => 'manage_collections', 'description' => 'Create, update, delete collections'],
            ['name' => 'view_taxes', 'description' => 'View taxes'],
            ['name' => 'manage_taxes', 'description' => 'Create, update, delete taxes'],
            ['name' => 'view_agreements', 'description' => 'View agreements'],
            ['name' => 'manage_agreements', 'description' => 'Create, update, delete agreements'],
            ['name' => 'view_reports', 'description' => 'View reports'],
            ['name' => 'manage_reports', 'description' => 'Generate and export reports'],
            ['name' => 'view_reminders', 'description' => 'View reminders'],
            ['name' => 'manage_reminders', 'description' => 'Create, send reminders'],
            ['name' => 'view_permissions', 'description' => 'View permissions'],
            ['name' => 'manage_permissions', 'description' => 'Manage role permissions'],
        ];
        DB::table('permissions')->insert($permissions);

        // Assign permissions to roles
        $rolePermissions = [
            // Admin: Full access
            ['role_id' => 1, 'permission_id' => 1], // view_dashboard
            ['role_id' => 1, 'permission_id' => 2], // view_properties
            ['role_id' => 1, 'permission_id' => 3], // manage_properties
            ['role_id' => 1, 'permission_id' => 4], // view_tenants
            ['role_id' => 1, 'permission_id' => 5], // manage_tenants
            ['role_id' => 1, 'permission_id' => 6], // view_users
            ['role_id' => 1, 'permission_id' => 7], // manage_users
            ['role_id' => 1, 'permission_id' => 8], // view_collections
            ['role_id' => 1, 'permission_id' => 9], // manage_collections
            ['role_id' => 1, 'permission_id' => 10], // view_taxes
            ['role_id' => 1, 'permission_id' => 11], // manage_taxes
            ['role_id' => 1, 'permission_id' => 12], // view_agreements
            ['role_id' => 1, 'permission_id' => 13], // manage_agreements
            ['role_id' => 1, 'permission_id' => 14], // view_reports
            ['role_id' => 1, 'permission_id' => 15], // manage_reports
            ['role_id' => 1, 'permission_id' => 16], // view_reminders
            ['role_id' => 1, 'permission_id' => 17], // manage_reminders
            ['role_id' => 1, 'permission_id' => 18], // view_permissions
            ['role_id' => 1, 'permission_id' => 19], // manage_permissions

            // Property Manager: Limited access
            ['role_id' => 2, 'permission_id' => 1], // view_dashboard
            ['role_id' => 2, 'permission_id' => 2], // view_properties
            ['role_id' => 2, 'permission_id' => 3], // manage_properties
            ['role_id' => 2, 'permission_id' => 4], // view_tenants
            ['role_id' => 2, 'permission_id' => 5], // manage_tenants
            ['role_id' => 2, 'permission_id' => 8], // view_collections
            ['role_id' => 2, 'permission_id' => 9], // manage_collections
            ['role_id' => 2, 'permission_id' => 10], // view_taxes
            ['role_id' => 2, 'permission_id' => 12], // view_agreements
            ['role_id' => 2, 'permission_id' => 13], // manage_agreements
            ['role_id' => 2, 'permission_id' => 14], // view_reports
            ['role_id' => 2, 'permission_id' => 16], // view_reminders
            ['role_id' => 2, 'permission_id' => 17], // manage_reminders

            // User: Minimal access
            ['role_id' => 3, 'permission_id' => 1], // view_dashboard
            ['role_id' => 3, 'permission_id' => 2], // view_properties
            ['role_id' => 3, 'permission_id' => 4], // view_tenants
            ['role_id' => 3, 'permission_id' => 8], // view_collections
            ['role_id' => 3, 'permission_id' => 10], // view_taxes
            ['role_id' => 3, 'permission_id' => 12], // view_agreements
            ['role_id' => 3, 'permission_id' => 14], // view_reports
            ['role_id' => 3, 'permission_id' => 16], // view_reminders
        ];
        DB::table('role_permissions')->insert($rolePermissions);
    }
}
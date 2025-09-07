<?php

namespace App\Http\Controllers;

use App\Models\MenuPermission;
use App\Models\MenuActionPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PermissionController extends Controller
{
    // public function getPermissions()
    // {
    //     $menuPermissions = MenuPermission::all();
    //     $actionPermissions = MenuActionPermission::all();

    //     return response()->json([
    //         'menu_permissions' => $menuPermissions,
    //         'action_permissions' => $actionPermissions,
    //     ]);
    // }
    public function getPermissions()
{
    $menuPermissions = MenuPermission::all()->map(function ($permission) {
        return [
            'id' => $permission->id,
            'menu_name' => $permission->menu_name,
            
            'icon' => $permission->icon, // Include icon
            'description' => $permission->description,
            'admin_permission' => $permission->admin_permission,
            'user_permission' => $permission->user_permission,
            'manager_permission' => $permission->manager_permission,
        ];
    });

    $actionPermissions = MenuActionPermission::all();

    return response()->json([
        'menu_permissions' => $menuPermissions,
        'action_permissions' => $actionPermissions,
    ]);
}

    public function updateMenuPermissions(Request $request)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*.id' => 'required|exists:menu_permissions,id',
            'permissions.*.admin_permission' => 'boolean',
            'permissions.*.user_permission' => 'boolean',
            'permissions.*.manager_permission' => 'boolean',
        ]);

        $user = Auth::user();

        foreach ($request->permissions as $permissionData) {
            MenuPermission::where('id', $permissionData['id'])->update([
                'admin_permission' => $permissionData['admin_permission'],
                'user_permission' => $permissionData['user_permission'],
                'manager_permission' => $permissionData['manager_permission'],
                'updated_by' => $user->id,
                'updated_at' => now(),
            ]);
        }

        return response()->json(['message' => 'Menu permissions updated successfully']);
    }

    public function updateActionPermissions(Request $request)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*.id' => 'required|exists:menu_action_permissions,id',
            'permissions.*.admin_permission' => 'boolean',
            'permissions.*.user_permission' => 'boolean',
            'permissions.*.manager_permission' => 'boolean',
        ]);

        $user = Auth::user();

        foreach ($request->permissions as $permissionData) {
            MenuActionPermission::where('id', $permissionData['id'])->update([
                'admin_permission' => $permissionData['admin_permission'],
                'user_permission' => $permissionData['user_permission'],
                'manager_permission' => $permissionData['manager_permission'],
                'updated_by' => $user->id,
                'updated_at' => now(),
            ]);
        }

        return response()->json(['message' => 'Action permissions updated successfully']);
    }

   
    // public function addMenuPermission(Request $request)
    // {
    //     $request->validate([
    //         'menu_name' => 'required|string|max:255',
    //         'icon' => 'nullable|string|max:255', // Validate icon field
    //         'description' => 'nullable|string',
    //         'admin_permission' => 'boolean',
    //         'user_permission' => 'boolean',
    //         'manager_permission' => 'boolean',
    //     ]);

    //     $user = Auth::user();

    //     $permission = MenuPermission::create([
    //         'menu_name' => $request->menu_name,
    //         'icon' => $request->icon, // Store icon
    //         'description' => $request->description,
    //         'admin_permission' => $request->admin_permission ?? false,
    //         'user_permission' => $request->user_permission ?? false,
    //         'manager_permission' => $request->manager_permission ?? false,
    //         'created_by' => $user->id,
    //     ]);

    //     return response()->json(['message' => 'Menu permission added successfully', 'permission' => $permission]);
    // }
public function addMenuPermission(Request $request)
{
    \Log::info('addMenuPermission request data:', $request->all()); // Debug log
    $request->validate([
        'menu_name' => 'required|string|max:255',
       
        'icon' => 'nullable|string|max:255',
        'description' => 'nullable|string',
        'admin_permission' => 'boolean',
        'user_permission' => 'boolean',
        'manager_permission' => 'boolean',
    ]);

    $user = Auth::user();

    $permission = MenuPermission::create([
        'menu_name' => $request->menu_name,
        
        'icon' => $request->icon,
        'description' => $request->description,
        'admin_permission' => $request->admin_permission ?? false,
        'user_permission' => $request->user_permission ?? false,
        'manager_permission' => $request->manager_permission ?? false,
        'created_by' => $user->id,
    ]);

    \Log::info('Created permission:', $permission->toArray()); // Debug log
    return response()->json(['message' => 'Menu permission added successfully', 'permission' => $permission]);
}
    public function addActionPermission(Request $request)
    {
        $request->validate([
            'action_name' => 'required|string|max:255',
            'admin_permission' => 'boolean',
            'user_permission' => 'boolean',
             'description' => 'nullable|string', // <-- added
            'manager_permission' => 'boolean',
        ]);

        $user = Auth::user();

        $permission = MenuActionPermission::create([
            'action_name' => $request->action_name,
            'admin_permission' => $request->admin_permission ?? 0,
            'user_permission' => $request->user_permission ?? 0,
            'manager_permission' => $request->manager_permission ?? 0,
            'description' => $request->description,
            'created_by' => $user->id,
        ]);

        return response()->json(['message' => 'Action permission added successfully', 'permission' => $permission]);
    }
}
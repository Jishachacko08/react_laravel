<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Role;

class RoleController extends Controller
{
    public function index()
{
    return Role::with('permissions')->get();
}

    public function updatePermissions(Request $request, $role)
    {
        $permissions = $request->input('permissions');

        // Assuming Role model has a relationship called `permissions`
        $roleModel = Role::where('name', $role)->firstOrFail();

        // Sync permissions (adjust this if your table/relationship differs)
        $roleModel->permissions()->sync($permissions);

        return response()->json(['message' => 'Permissions updated successfully']);
    }
}

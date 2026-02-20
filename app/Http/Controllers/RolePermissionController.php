<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;


class RolePermissionController extends Controller
{

    public function createRole(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
        ]);
        Role::create(['name' => $request->name, 'guard_name' => 'sanctum']);
        return response()->json(['message' => 'Role created successfully.']);
    }
    public function createPermission(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name',
        ]);

        Permission::create(['name' => $request->name, 'guard_name' => 'sanctum']);
        return response()->json(['message' => 'Permission created successfully.']);
    }
    public function assignPermissionToRole(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'role' => 'required|exists:roles,name',
            'permissions' => 'required',
        ]);

        $permissions = is_array($request->permissions)
            ? $request->permissions
            : [$request->permissions];

        $role = Role::where('name', $request->role)
            ->where('guard_name', 'sanctum')
            ->firstOrFail();

        $role->givePermissionTo($permissions);

        return response()->json([
            'message' => 'Permissions assigned to role.',
            'role' => $role->name,
            'permissions' => $role->getPermissionNames(),
        ]);
    }
    public function assignRoleToUser(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::findOrFail($request->user_id);
        $user->assignRole($request->role);

        return response()->json([
            'success' => true,
            'message' => 'Role assigned to user successfully.',
            'data' => [
                'user_id' => $user->id,
                'role' => $request->role
            ]
        ]);

    }

    public function getRolePermissions()
    {
        $roles = Role::with('permissions')->get();

        $rolePermissions = $roles->map(function ($role) {
            return [
                'role' => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        return response()->json($rolePermissions);
    }
}

<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;


class UserController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role' => 'required|exists:roles,name',
        ]);

        $loggedInUser = $request->user();

        if ($loggedInUser->hasRole('Admin')) {
            if (in_array($request->role, ['Super Admin', 'Admin'])) {
                return response()->json(['message' => 'Admins cannot create Super Admins or other Admins.'], 403);
            }
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole($request->role);

        return response()->json(['message' => 'User created successfully', 'user' => $user]);
    }
    public function rolesPermissions(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    public function listAdmins()
    {
        $admins = User::role('Admin')->get(['id', 'name', 'email', 'status']);

        return response()->json($admins);
    }

    public function updateAdminStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,inactive',
        ]);

        $admin = User::role('Admin')->findOrFail($id);
        $admin->update(['status' => $request->status]);

        return response()->json(['message' => 'Admin status updated successfully.', 'admin' => $admin]);
    }
    public function profile(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role'  => $user->getRoleNames()->first()
            ],
        ]);
    }
}

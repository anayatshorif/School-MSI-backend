<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',
            'permission-list',
            'permission-create',
            'permission-edit',
            'permission-delete',
            'student-list',
            'student-create',
            'student-edit',
            'student-delete',
            'teacher-list',
            'teacher-create',
            'teacher-edit',
            'teacher-delete',
            'parent-list',
            'parent-create',
            'parent-edit',
            'parent-delete',
            'accountant-list',
            'accountant-create',
            'accountant-edit',
            'accountant-delete',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'sanctum']);
        }

        $superAdmin = Role::where('name', 'Super Admin')->first();
        $superAdmin->givePermissionTo(Permission::all());

        $admin = Role::where('name', 'Admin')->first();
        $admin->givePermissionTo([
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'student-list',
            'student-create',
            'student-edit',
            'student-delete',
            'teacher-list',
            'teacher-create',
            'teacher-edit',
            'teacher-delete',
            'parent-list',
            'parent-create',
            'parent-edit',
            'parent-delete',
            'accountant-list',
            'accountant-create',
            'accountant-edit',
            'accountant-delete',
        ]);

        $teacher = Role::where('name', 'Teacher')->first();
        $teacher->givePermissionTo([
            'student-list',
            'student-edit',
        ]);

        $student = Role::where('name', 'Student')->first();
        $student->givePermissionTo([
            'student-list',
        ]);

        $parent = Role::where('name', 'Parent')->first();
        $parent->givePermissionTo([
            'student-list',
        ]);

        $accountant = Role::where('name', 'Accountant')->first();
        $accountant->givePermissionTo([
            'accountant-list',
        ]);
    }
}

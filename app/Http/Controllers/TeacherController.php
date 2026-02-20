<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class TeacherController extends Controller
{
    public function index(): \Illuminate\Http\JsonResponse
    {
        $teachers = Teacher::with('user')
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json($teachers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'password'      => 'required|min:8',
            'phone_number'  => 'nullable|string',
            'address'       => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender'        => 'nullable|in:male,female,other',
        ]);

        DB::beginTransaction();

        try {
            $lastTeacher = Teacher::latest('id')->first();
            $nextId = $lastTeacher ? $lastTeacher->id + 1 : 1;
            $employeeId = 'TCH' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $user->assignRole('Teacher');

            $teacher = Teacher::create([
                'user_id'       => $user->id,
                'employee_id'   => $employeeId,
                'phone_number'  => $request->phone_number,
                'address'       => $request->address,
                'date_of_birth' => $request->date_of_birth,
                'gender'        => $request->gender,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Teacher created successfully',
                'data'    => $teacher
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();

            // Optional: log the error for debugging
            Log::error('Failed to create teacher', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Failed to create teacher',
                'error'   => $e->getMessage()
            ], 500);
        }
    }




    public function show($id)
    {
       try{
           $teacher = Teacher::with('user')->findOrFail($id);
           return response()->json($teacher);
       } catch (ModelNotFoundException $e) {
           return response()->json([
               'message' => 'Teacher not found',
               'error'   => $e->getMessage()
           ], 404);
       } catch (\Throwable $e) {
           return response()->json([
               'message' => 'Failed to fetch teacher',
               'error'   => $e->getMessage()
           ], 500);
       }
    }

    public function update(Request $request, $id)
    {
        try {
            $teacher = Teacher::findOrFail($id);
            $user = $teacher->user;

            $request->validate([
                'name'          => 'sometimes|required|string|max:255',
                'email'         => 'sometimes|required|email|unique:users,email,' . $user->id,
                'password'      => 'nullable|min:8',
                'phone_number'  => 'nullable|string',
                'address'       => 'nullable|string',
                'date_of_birth' => 'nullable|date',
                'gender'        => 'nullable|in:male,female,other',
            ]);

            DB::beginTransaction();

            $user->update([
                'name'     => $request->name ?? $user->name,
                'email'    => $request->email ?? $user->email,
                'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
            ]);

            $teacher->update($request->only([
                'employee_id', 'phone_number', 'address', 'date_of_birth', 'gender'
            ]));

            DB::commit();

            return response()->json([
                'message' => 'Teacher updated successfully',
                'data'    => $teacher->load('user')
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Teacher not found.',
                'error'   => 'No teacher exists with the provided ID.'
            ], 404);

        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Teacher update failed', [
                'teacher_id' => $id,
                'error'      => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to update teacher.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
       try{
           $teacher = Teacher::findOrFail($id);
           $teacher->user()->delete();
           $teacher->delete();
           return response()->json(['message' => 'Teacher deleted successfully']);
       } catch (ModelNotFoundException $e) {
           return response()->json([
               'message' => 'Teacher not found',
               'error'   => $e->getMessage()
           ], 404);
       } catch (\Throwable $e) {
           return response()->json([
               'message' => 'Failed to delete teacher',
               'error'   => $e->getMessage()
           ], 500);
       }
    }
}

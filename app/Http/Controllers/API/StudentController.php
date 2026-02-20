<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    public function index(): \Illuminate\Http\JsonResponse
    {
        $students = Student::with('user', 'class', 'section')->get();
        return response()->json($students);
    }

    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'              => 'required|string',
            'email'             => 'required|email|unique:users,email',
            'password'          => 'required|string|min:8',
            'class_id'          => 'required|exists:classes,id',
            'section_id'        => 'required|exists:sections,id',
            'roll_number'       => 'nullable|string',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|string|in:male,female,other',
            'address'           => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();


            $user = User::create([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => bcrypt($validated['password']),
                'role'     => 'student',
            ]);
            $latestId = Student::max('id') + 1;
            $admissionNumber = 'STU' . str_pad($latestId, 8, '0', STR_PAD_LEFT);
            $user->assignRole('Student');

            $student=Student::create([
                'user_id'          => $user->id,
                'admission_number' => $admissionNumber,
                'roll_number'      => $request->roll_number,
                'date_of_birth'    => $request->date_of_birth,
                'gender'           => $request->gender,
                'address'          => $request->address,
                'class_id'         => $validated['class_id'],
                'section_id'       => $validated['section_id'],
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Student created successfully',
                'student' => $student,$user
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to create student', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to create student', 'error' => $e->getMessage()], 500);
        }
    }
    public function show($id)
    {
        try {
            $student = Student::with('user', 'class', 'section')->findOrFail($id);
            return response()->json($student);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Student not found.'], 404);
        }
    }
    public function update(Request $request, $id)
    {
        try {
            $student = Student::findOrFail($id);
            $user = $student->user;

            $request->validate([
                'name'              => 'sometimes|string',
                'email'             => 'sometimes|email|unique:users,email,' . $user->id,
                'password'          => 'nullable|string|min:8',
                'class_id'          => 'sometimes|exists:classes,id',
                'section_id'        => 'sometimes|exists:sections,id',
                'date_of_birth'     => 'sometimes|date',
                'address'           => 'sometimes|string',
                'roll_number'       => 'sometimes|string',
                'gender'            => 'sometimes|string|in:male,female,other',
            ]);

            $user->update([
                'name'     => $request->name ?? $user->name,
                'email'    => $request->email ?? $user->email,
                'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
            ]);

            $student->update($request->only([
                'roll_number', 'date_of_birth',
                'gender', 'address', 'class_id', 'section_id'
            ]));

            return response()->json(['message' => 'Student updated successfully.']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Student not found.'], 404);
        }
    }
    public function destroy($id)
    {
        try {
            $student = Student::findOrFail($id);

            $student->user()->delete();

            $student->delete();

            return response()->json(['message' => 'Student deleted successfully.']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Student not found.'], 404);
        }
    }

}

<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ClassController extends Controller
{
    public function index()
    {
        return response()->json(ClassModel::with('sections')->get());
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:classes,name'
        ]);

        try {
            $class = ClassModel::create(['name' => $request->name]);
            return response()->json(['message' => 'Class created', 'data' => $class], 201);
        } catch (\Throwable $e) {
            Log::error('Failed to create class', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to create class', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $class = ClassModel::with('sections')->findOrFail($id);
            return response()->json(['data' => $class]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Class not found'], 404);
        } catch (\Throwable $e) {
            Log::error('Failed to fetch class', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to fetch class', 'error' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|unique:classes,name,' . $id
        ]);

        try {
            $class = ClassModel::findOrFail($id);
            $class->update(['name' => $request->name]);

            return response()->json(['message' => 'Class updated', 'data' => $class]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Class not found'], 404);
        } catch (\Throwable $e) {
            Log::error('Failed to update class', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update class', 'error' => $e->getMessage()], 500);
        }
    }
    public function destroy($id)
    {
        try {
            $class = ClassModel::findOrFail($id);
            $class->delete();

            return response()->json(['message' => 'Class deleted']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Class not found'], 404);
        } catch (\Throwable $e) {
            Log::error('Failed to delete class', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to delete class', 'error' => $e->getMessage()], 500);
        }
    }
}

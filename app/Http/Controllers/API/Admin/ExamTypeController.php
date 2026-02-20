<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Http\Request;

class ExamTypeController extends Controller
{
    public function index() {
        return ExamType::all();
    }

    public function store(Request $request) {
        try {
            $data = $request->validate([
                'name' => 'required|unique:exam_types,name'
            ]);
            $examType = ExamType::create($data);
            return response()->json([
                'message' => 'Exam type created',
                'data' => $examType ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating Exam type',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function show($id){
        try{
            $examType = ExamType::findOrFail($id);
            return response()->json($examType);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Exam type not found',
                'error'   => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch exam type',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function update(Request $request, $id){
        try {
            $data = $request->validate([
                'name' => 'sometimes|string|unique:exam_types,name,id'
            ]);

            $examType = ExamType::findOrFail($id);
            $examType->update($data);
            return response()->json([
                'message' => 'Exam type updated',
                'data' => $examType
            ], 201);

        }catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating Exam type',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id){
        try{
            $examType = ExamType::findOrFail($id);
            $examType->delete();
            return response()->json([
                'message' => 'Exam type deleted'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Exam type not found',
                'error' => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to delete exam type',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}

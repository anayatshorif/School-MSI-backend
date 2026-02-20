<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSchedule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamScheduleController extends Controller
{
    public function index()
    {
        return ExamSchedule::all();
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'exam_type_id' => 'required|exists:exam_types,id',
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'exam_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'max_marks' => 'nullable|integer|min:1',
            'instructions' => 'nullable|string'
        ]);
        try {
            DB::beginTransaction();
            $examSchedule = ExamSchedule::create($data);
            DB::commit();
            return response()->json([
                'message' => 'Exam schedule created successfully.',
                'data' => $examSchedule
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create exam schedule.',
                'error' => $e->getMessage()
            ], 500);
        }

    }
    public function show($id)
    {
        try {
            $examSchedule = ExamSchedule::findOrFail($id);
            return response()->json($examSchedule);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Exam schedule not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    public function update(Request $request, $id){
        try{
            $data = $request->validate([
                'exam_type_id' => 'sometimes|exists:exam_types,id',
                'class_id' => 'sometimes|exists:classes,id',
                'section_id' => 'sometimes|exists:sections,id',
                'subject_id' => 'sometimes|exists:subjects,id',
                'teacher_id' => 'nullable|exists:teachers,id',
                'exam_date' => 'sometimes|date',
                'start_time' => 'nullable|date_format:H:i',
                'end_time' => 'nullable|date_format:H:i|after:start_time',
                'max_marks' => 'nullable|integer|min:1',
                'instructions' => 'nullable|string'
            ]);
            $examSchedule = ExamSchedule::findOrFail($id);
            $examSchedule->update($data);
            return $examSchedule;

        }catch (ModelNotFoundException $e){
            return response()->json([
                'message' => 'Exam schedule not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
    public function destroy($id){
        try{
            $examSchedule = ExamSchedule::findOrFail($id);
            $examSchedule->delete();
            return response()->json([
                'message' => 'Exam schedule deleted successfully.'
            ], 200);
        }catch (ModelNotFoundException $e){
            return response()->json([
                'message' => 'Exam schedule not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}

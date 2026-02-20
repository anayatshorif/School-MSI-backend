<?php

namespace App\Http\Controllers\API\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ExamSchedule;
use App\Models\Mark;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class MarkController extends Controller
{
    public function studentsForExam($exam_schedule_id)
    {
        $exam = ExamSchedule::findOrFail($exam_schedule_id);

        if (!auth()->user()->teacher || auth()->user()->teacher->id !== $exam->teacher_id) {
            return response()->json(['message' => 'Unauthorized: You are not assigned to this exam.'], 403);
        }

        $students = Student::where('class_id', $exam->class_id)
            ->where('section_id', $exam->section_id)
            ->get();

        return response()->json([
            'exam_schedule' => $exam,
            'students' => $students,
        ]);
    }
    public function store(Request $request, $exam_schedule_id)
    {
        try {
            $exam = ExamSchedule::findOrFail($exam_schedule_id);

            if (!auth()->user()->teacher || auth()->user()->teacher->id !== $exam->teacher_id) {
                return response()->json(['message' => 'Unauthorized: You are not assigned to this exam.'], 403);
            }

            $request->validate([
                'marks' => 'required|array',
                'marks.*.student_id' => 'required|exists:students,id',
                'marks.*.obtained_marks' => 'required|numeric|min:0|max:' . ($exam->max_marks ?? 100),
                'marks.*.remarks' => 'nullable|string',
            ]);
            DB::beginTransaction();

            foreach ($request->marks as $entry) {
                Mark::updateOrCreate(
                    [
                        'exam_schedule_id' => $exam_schedule_id,
                        'student_id' => $entry['student_id'],
                    ],
                    [
                        'obtained_marks' => $entry['obtained_marks'],
                        'remarks' => $entry['remarks'] ?? null,
                    ]
                );
            }

            DB::commit();

            return response()->json(['message' => 'Marks saved successfully.']);

        }catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to save marks.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

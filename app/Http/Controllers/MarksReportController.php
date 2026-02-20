<?php

namespace App\Http\Controllers;

use App\Models\ExamType;
use App\Models\Mark;
use App\Models\Student;
use Illuminate\Http\Request;

class MarksReportController extends Controller
{
    public function allExamMarksForStudent($studentId): \Illuminate\Http\JsonResponse
    {
        $student = Student::findOrFail($studentId);


        $marks = Mark::with(['examSchedule.subject', 'examSchedule.examType'])
            ->where('student_id', $studentId)
            ->get();


        $groupedByExamType = $marks->groupBy(function ($mark) {
            return $mark->examSchedule->examType->id;
        });


        $result = $groupedByExamType->map(function ($groupedMarks) {
            $examType = $groupedMarks->first()->examSchedule->examType;

            $totalObtained = $groupedMarks->sum('obtained_marks');
            $totalMax = $groupedMarks->sum(fn($mark) => $mark->examSchedule->max_marks ?? 0);
            $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;

            return [
                'exam_type_id' => $examType->id,
                'exam_type' => $examType->name,
                'total_obtained' => $totalObtained,
                'total_max' => $totalMax,
                'percentage' => $percentage,
                'marks' => $groupedMarks->map(function ($mark) {
                    return [
                        'subject' => $mark->examSchedule->subject->name ?? 'N/A',
                        'obtained_marks' => $mark->obtained_marks,
                        'max_marks' => $mark->examSchedule->max_marks ?? 0,
                    ];
                })->values()
            ];
        })->values();

        return response()->json([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'exam_results' => $result
        ]);
    }
    public function studentMarksByExam(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'exam_type_id' => 'required|exists:exam_types,id',
        ]);

        $studentId = $request->student_id;
        $examTypeId = $request->exam_type_id;

        $examSchedules = \App\Models\ExamSchedule::where('exam_type_id', $examTypeId)->get();

        $report = [];
        $totalObtained = 0;
        $totalMax = 0;

        foreach ($examSchedules as $schedule) {
            $mark = \App\Models\Mark::where('student_id', $studentId)
                ->where('exam_schedule_id', $schedule->id)
                ->first();

            $obtained = $mark->obtained_marks ?? 0;
            $max = $schedule->max_marks ?? 0;

            $report[] = [
                'subject' => $schedule->subject->name,
                'obtained_marks' => $obtained,
                'max_marks' => $max,
                'remarks' => $mark->remarks ?? null,
            ];

            $totalObtained += $obtained;
            $totalMax += $max;
        }

        return response()->json([
            'student_id' => $studentId,
            'exam_type_id' => $examTypeId,
            'total_obtained' => $totalObtained,
            'total_max' => $totalMax,
            'percentage' => $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0,
            'subjects' => $report
        ]);
    }
    public function classMarksByExam(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'exam_type_id' => 'required|exists:exam_types,id',
        ]);

        $students = \App\Models\Student::with('user')
            ->where('class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->get();

        $examSchedules = \App\Models\ExamSchedule::where('exam_type_id', $request->exam_type_id)
            ->where('class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->get();

        $response = [];

        foreach ($students as $student) {
            $studentTotal = 0;
            $studentMax = 0;
            $subjects = [];

            foreach ($examSchedules as $schedule) {
                $mark = \App\Models\Mark::where('student_id', $student->id)
                    ->where('exam_schedule_id', $schedule->id)
                    ->first();

                $obtained = $mark->obtained_marks ?? 0;
                $max = $schedule->max_marks ?? 0;

                $subjects[] = [
                    'subject' => $schedule->subject->name,
                    'obtained_marks' => $obtained,
                    'max_marks' => $max,
                    'remarks' => $mark->remarks ?? null,
                ];

                $studentTotal += $obtained;
                $studentMax += $max;
            }

            $response[] = [
                'student_id' => $student->id,
                'student_name' => $student->user->name,
                'total_obtained' => $studentTotal,
                'total_max' => $studentMax,
                'percentage' => $studentMax > 0 ? round(($studentTotal / $studentMax) * 100, 2) : 0,
                'subjects' => $subjects
            ];
        }

        return response()->json([
            'exam_type_id' => $request->exam_type_id,
            'class_id' => $request->class_id,
            'section_id' => $request->section_id,
            'students' => $response
        ]);
    }
    public function studentTotalByExam(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'exam_type_id' => 'required|exists:exam_types,id',
        ]);

        $student = \App\Models\Student::with('user')->findOrFail($request->student_id);

        $examSchedules = \App\Models\ExamSchedule::where('exam_type_id', $request->exam_type_id)
            ->where('class_id', $student->class_id)
            ->where('section_id', $student->section_id)
            ->get();

        $subjects = [];
        $totalObtained = 0;
        $totalMax = 0;

        foreach ($examSchedules as $schedule) {
            $mark = \App\Models\Mark::where('exam_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->first();

            $obtained = $mark->obtained_marks ?? 0;
            $max = $schedule->max_marks ?? 0;

            $subjects[] = [
                'subject' => $schedule->subject->name,
                'obtained_marks' => $obtained,
                'max_marks' => $max,
                'remarks' => $mark->remarks ?? null,
            ];

            $totalObtained += $obtained;
            $totalMax += $max;
        }

        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
        $grade = $this->calculateGrade($percentage);

        return response()->json([
            'student_id' => $student->id,
            'student_name' => $student->user->name,
            'exam_type_id' => $request->exam_type_id,
            'total_obtained' => $totalObtained,
            'total_max' => $totalMax,
            'percentage' => $percentage,
            'grade' => $grade,
        ]);
    }

    private function calculateGrade($percentage): string
    {
        if ($percentage >= 80) return 'A+';
        if ($percentage >= 70) return 'A';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C';
        if ($percentage >= 40) return 'D';
        return 'F';
    }
}

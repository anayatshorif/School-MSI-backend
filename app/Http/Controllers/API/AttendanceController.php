<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function studentsByClassSection(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);
        $teacher = auth()->user()->Teacher;

        if (!$teacher || !$this->isAssigned($teacher->id, $request->class_id, $request->section_id)) {
            return response()->json(['message' => 'Unauthorized access'], 403);
        }


        $students = Student::where('class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->with(['user'])
            ->get();

        return response()->json(['students' => $students]);
    }
    public function submitAttendance(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
            'attendances' => 'required|array',
            'attendances.*.student_id' => 'required|exists:students,id',
            'attendances.*.status' => 'required|in:present,absent,late,leave',
            'attendances.*.remarks' => 'nullable|string',
        ]);

        $teacher = auth()->user()->teacher;
        if (!$teacher || !$this->isAssigned($teacher->id, $request->class_id, $request->section_id)) {
            return response()->json(['message' => 'Unauthorized access'], 403);
        }
        $teacherId = $teacher->id;

        foreach ($request->attendances as $entry) {
            Attendance::updateOrCreate(
                [
                    'student_id' => $entry['student_id'],
                    'attendance_date' => $request->date,
                ],
                [
                    'class_id' => $request->class_id,
                    'section_id' => $request->section_id,
                    'status' => $entry['status'],
                    'remarks' => $entry['remarks'] ?? null,
                    'marked_by_teacher_id' => $teacherId,
                ]
            );
        }

        return response()->json(['message' => 'Attendance submitted successfully']);
    }
    public function getAttendanceRecords(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $teacher = auth()->user()->Teacher;

        if (!$teacher || !$this->isAssigned($teacher->id, $request->class_id, $request->section_id)) {
            return response()->json(['message' => 'Unauthorized access'], 403);
        }

        $records = Attendance::with(['student.user'])
            ->where('class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->where('attendance_date', $request->date)
            ->get();

        return response()->json([
            'attendance_date' => $request->date,
            'records' => $records,
        ]);
    }
    protected function isAssigned($teacherId, $classId, $sectionId)
    {
        return Timetable::where('teacher_id', $teacherId)
            ->where('class_id', $classId)
            ->where('section_id', $sectionId)
            ->exists();
    }

    public function studentAttendance(Request $request, $student_id): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ]);

        $query = Attendance::with('Student')
            ->where('student_id', $student_id)
            ->whereBetween('attendance_date', [$request->start_date, $request->end_date])
            ->orderBy('attendance_date');

        $data = $query->get();

        return response()->json([
            'student_id' => $student_id,
            'start_date' => $request->start_date,
            'end_date'   => $request->end_date,
            'records'    => $data
        ]);
    }
    public function classSummary(Request $request)
    {
        $request->validate([
            'class_id'    => 'required|exists:classes,id',
            'section_id'  => 'required|exists:sections,id',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
        ]);

        $query = Attendance::where('class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->whereBetween('attendance_date', [$request->start_date, $request->end_date]);


        $summary = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');

        return response()->json([
            'class_id'   => $request->class_id,
            'section_id' => $request->section_id,
            'summary'    => $summary,
        ]);
    }

}

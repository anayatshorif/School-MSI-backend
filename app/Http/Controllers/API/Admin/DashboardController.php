<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassModel;
use App\Models\ExamSchedule;
use App\Models\FeePayment;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function adminDashboard(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'total_students' => Student::count(),
            'total_teachers' => Teacher::count(),
            'total_classes' => ClassModel::count(),
            'total_sections' => Section::count(),
            'total_users' => User::count(),
            'recent_users' => User::latest()->take(5)->get(['id', 'name', 'email', 'created_at']),
        ]);
    }

    public function teacherDashboard()
    {
        $user = Auth::user();
        $teacher = Teacher::where('user_id', $user->id)->first();

        if (!$teacher) {
            return response()->json(['message' => 'Teacher not found'], 404);
        }


        $timetableEntries = Timetable::with('class', 'section')
            ->where('teacher_id', $teacher->id)
            ->get();

        $assignedClassesSections = $timetableEntries
            ->map(function ($entry) {
                return [
                    'class_id' => $entry->class_id,
                    'class_name' => $entry->class->name ?? '',
                    'section_id' => $entry->section_id,
                    'section_name' => $entry->section->name ?? '',
                ];
            })
            ->unique();


        $studentCount = Student::whereIn('class_id', $assignedClassesSections->pluck('class_id'))
            ->whereIn('section_id', $assignedClassesSections->pluck('section_id'))
            ->count();


        $today = Carbon::now()->format('l');
        $todaysSchedule = Timetable::with('class', 'section', 'subject',)
            ->where('teacher_id', $teacher->id)
            ->where('day_of_week', $today)
            ->orderBy('start_time')
            ->get();


        $todayDate = Carbon::now()->toDateString();
        $studentsAssigned = Student::whereIn('class_id', $assignedClassesSections->pluck('class_id'))
            ->whereIn('section_id', $assignedClassesSections->pluck('section_id'))
            ->pluck('id');

        $studentsWithAttendance = Attendance::whereDate('attendance_date', $todayDate)
            ->whereIn('student_id', $studentsAssigned)
            ->pluck('student_id');

        $pendingAttendanceCount = $studentsAssigned->diff($studentsWithAttendance)->count();

        return response()->json([
            'teacher_id' => $teacher->id,
            'assigned_classes_sections' => $assignedClassesSections->values(),
            'total_students' => $studentCount,
            'todays_timetable' => $todaysSchedule,
            'pending_attendance_count' => $pendingAttendanceCount,
        ]);
    }

    public function studentDashboard()
    {
        $user = Auth::user();

        $student = Student::with('class', 'section')
            ->where('user_id', $user->id)
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Student not found'], 404);
        }

        $today = Carbon::now()->toDateString();


        $classSection = [
            'class' => $student->class->name ?? null,
            'section' => $student->section->name ?? null,
        ];


        $latestAttendance = Attendance::where('student_id', $student->id)
            ->orderBy('attendance_date', 'desc')
            ->first();


        $upcomingExams = ExamSchedule::with('examType', 'subject')
            ->where('class_id', $student->class_id)
            ->where('section_id', $student->section_id)
            ->whereDate('exam_date', '>=', $today)
            ->orderBy('exam_date')
            ->take(5)
            ->get();


        $latestMarks = Mark::with('examSchedule.examType', 'examSchedule.subject')
            ->where('student_id', $student->id)
            ->latest()
            ->take(5)
            ->get();


        $fees = StudentFeeAssignment::where('student_id', $student->id)->get();
        $totalDue = $fees->sum('amount_due');
        $totalPaid = $fees->sum('amount_paid');
        $pending = $totalDue - $totalPaid;


        $attendanceRecords = Attendance::where('student_id', $student->id)->get();
        $totalDays = $attendanceRecords->count();
        $presentDays = $attendanceRecords->where('status', 'present')->count();
        $attendancePercentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;


        $marksSummary = Mark::where('student_id', $student->id)->get();
        $totalObtained = $marksSummary->sum('obtained_marks');
        $totalMax = $marksSummary->sum(fn($mark) => optional($mark->examSchedule)->max_marks ?? 0);
        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;

        return response()->json([
            'student' => $student->name ?? $user->name,
            'class_section' => $classSection,
            'latest_attendance' => $latestAttendance,
            'upcoming_exams' => $upcomingExams,
            'recent_marks' => $latestMarks,
            'fee_summary' => [
                'total_due' => $totalDue,
                'total_paid' => $totalPaid,
                'pending_amount' => $pending,
            ],
            'attendance_summary' => [
                'total_days' => $totalDays,
                'present_days' => $presentDays,
                'attendance_percentage' => $attendancePercentage,
            ],
            'marks_summary' => [
                'total_obtained' => $totalObtained,
                'total_max' => $totalMax,
                'percentage' => $percentage,
            ]
        ]);
    }
    public function accountantDashboard()
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $yearStart = $today->copy()->startOfYear();


        $dailyTotal = FeePayment::whereDate('payment_date', $today)->sum('amount');


        $monthlyTotal = FeePayment::whereBetween('payment_date', [$monthStart, $today])->sum('amount');
        $yearlyTotal = FeePayment::whereBetween('payment_date', [$yearStart, $today])->sum('amount');


        $outstanding = StudentFeeAssignment::select(
            DB::raw('COUNT(*) as total_pending'),
            DB::raw('SUM(amount_due - amount_paid) as total_due')
        )
            ->whereColumn('amount_paid', '<', 'amount_due')
            ->first();


        $recentPayments = FeePayment::with('student', 'student.class', 'student.section')
            ->orderBy('payment_date', 'desc')
            ->take(10)
            ->get();


        $topFees = FeePayment::select(
            'fee_structures.fee_type_id',
            'fee_types.name as fee_type_name',
            DB::raw('SUM(fee_payments.amount) as total_collected')
        )
            ->join('student_fee_assignments', 'fee_payments.student_fee_assignment_id', '=', 'student_fee_assignments.id')
            ->join('fee_structures', 'student_fee_assignments.fee_structure_id', '=', 'fee_structures.id')
            ->join('fee_types', 'fee_structures.fee_type_id', '=', 'fee_types.id')
            ->groupBy('fee_structures.fee_type_id', 'fee_types.name')
            ->orderByDesc('total_collected')
            ->take(5)
            ->get()
            ->map(function($item) {
                return [
                    'fee_type' => $item->fee_type_name,
                    'collected' => $item->total_collected
                ];
            });
        return response()->json([
            'daily_collection' => $dailyTotal,
            'monthly_collection' => $monthlyTotal,
            'yearly_collection' => $yearlyTotal,
            'outstanding' => [
                'students_with_dues' => $outstanding->total_pending ?? 0,
                'total_due_amount' => $outstanding->total_due ?? 0,
            ],
            'recent_payments' => $recentPayments,
            'top_fee_types' => $topFees
        ]);


    }
}

<?php

use App\Http\Controllers\API\Admin\DashboardController;
use App\Http\Controllers\API\Admin\ExamScheduleController;
use App\Http\Controllers\API\Admin\ExamTypeController;
use App\Http\Controllers\API\Admin\FeePaymentController;
use App\Http\Controllers\API\Admin\FeeStructureController;
use App\Http\Controllers\API\Admin\FeeTypeController;
use App\Http\Controllers\API\Admin\NoticeController;
use App\Http\Controllers\API\Admin\StudentFeeAssignmentController;
use App\Http\Controllers\API\Student\FeeController;
use App\Http\Controllers\API\AttendanceController;
use App\Http\Controllers\API\ClassController;
use App\Http\Controllers\API\loginController;
use App\Http\Controllers\API\SectionController;
use App\Http\Controllers\API\StudentController;
use App\Http\Controllers\API\SubjectController;
use App\Http\Controllers\API\Teacher\MarkController;
use App\Http\Controllers\API\TimetableController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\MarksReportController;
use App\Http\Controllers\TeacherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RolePermissionController;


Route::post('login',[loginController::class,'login']);

Route::middleware(['auth:sanctum'])->get('/user-profile/roles-permissions', [UserController::class, 'rolesPermissions']);
Route::middleware(['auth:sanctum'])->get('/user-profile', [UserController::class, 'profile']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [LoginController::class, 'logout']);
    Route::get('/user', [LoginController::class, 'user']);
});

Route::middleware(['auth:sanctum', 'permission:user-create'])->group(function () {

    Route::post('/create-user', [UserController::class, 'store']);
    Route::get('/admins', [UserController::class, 'listAdmins'])->middleware('permission:user-list');
    Route::put('/admins/{id}/status', [UserController::class, 'updateAdminStatus'])->middleware('permission:user-edit');

});



Route::middleware(['auth:sanctum', 'role:Super Admin|Admin'])->group(function () {

    Route::post('/create_roles', [RolePermissionController::class, 'createRole'])->middleware('permission:role-create');
    Route::post('/create_permissions', [RolePermissionController::class, 'createPermission'])->middleware('permission:permission-create');
    Route::post('/roles/assign-permissions', [RolePermissionController::class, 'assignPermissionToRole'])->middleware('permission:role-edit');
    Route::post('/roles/assign-role-to-user', [RolePermissionController::class, 'assignRoleToUser'])->middleware('permission:user-edit');
    Route::get('/roles/permissions', [RolePermissionController::class, 'getRolePermissions'])->middleware('permission:role-list');

});


Route::middleware(['auth:sanctum', 'role:Admin'])->prefix('Admin')->group(function () {

    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::get('/search-teachers/{id}', [TeacherController::class, 'show']);
    Route::post('/update-teachers/{id}', [TeacherController::class, 'update']);
    Route::delete('/delete-teachers/{id}', [TeacherController::class, 'destroy']);

    Route::get('/classes', [ClassController::class, 'index']);
    Route::post('/create-classes', [ClassController::class, 'store']);
    Route::get('/search-classes/{id}', [ClassController::class, 'show']);
    Route::post('/update-classes/{id}', [ClassController::class, 'update']);
    Route::delete('/delete-classes/{id}', [ClassController::class, 'destroy']);

    Route::get('/sections', [SectionController::class, 'index']);
    Route::post('/create-sections', [SectionController::class, 'store']);
    Route::get('/search-sections/{id}', [SectionController::class, 'show']);
    Route::post('/update-sections/{id}', [SectionController::class, 'update']);
    Route::delete('/delete-sections/{id}', [SectionController::class, 'destroy']);

    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::post('/create-subjects', [SubjectController::class, 'store']);
    Route::get('/search-subjects/{id}', [SubjectController::class, 'show']);
    Route::post('/update-subjects/{id}', [SubjectController::class, 'update']);
    Route::delete('/delete-subjects/{id}', [SubjectController::class, 'destroy']);

    Route::apiResource('timetables', TimetableController::class);

    Route::apiResource('Exam-types', ExamTypeController::class);

    Route::apiResource('exam-schedule', ExamScheduleController::class);

    Route::apiResource('fee-types', FeeTypeController::class);

    Route::apiResource('fee-structures', FeeStructureController::class);

    // Fee Assignment
    Route::post('/fee-assignments/class', [StudentFeeAssignmentController::class, 'assignToClass']);
    Route::get('/students/{student_id}/fees', [StudentFeeAssignmentController::class, 'getStudentFees']);
    Route::get('/fee-status/class', [StudentFeeAssignmentController::class, 'getFeeStatusByClass']);

    // Fee Payments
    Route::post('/fee-payments', [FeePaymentController::class, 'recordPayment']);
    Route::get('/students/{student_id}/payments', [FeePaymentController::class, 'getPaymentHistory']);

    Route::get('fee-collection/summary', [FeePaymentController::class, 'collectionSummary']);

    Route::apiResource('notices', NoticeController::class);

    Route::get('/dashboard/admin', [DashboardController::class, 'adminDashboard']);

    Route::get('/dashboard/accountant', [DashboardController::class, 'accountantDashboard']);
});

Route::middleware(['auth:sanctum', 'role:Teacher'])->prefix('Teacher')->group(function () {

    Route::get('/students', [StudentController::class, 'index']);
    Route::post('/create-students', [StudentController::class, 'store']);
    Route::get('/search-students/{id}', [StudentController::class, 'show']);
    Route::post('/update-students/{id}', [StudentController::class, 'update']);
    Route::delete('/delete-students/{id}', [StudentController::class, 'destroy']);

    Route::get('/classes', [ClassController::class, 'index']);
    Route::get('/sections', [SectionController::class, 'index']);
    Route::get('/search-classes/{id}', [ClassController::class, 'show']);

    Route::post('/attendance/students', [AttendanceController::class, 'studentsByClassSection']);
    Route::post('/attendance/submit', [AttendanceController::class, 'submitAttendance']);
    Route::get('/attendance/records', [AttendanceController::class, 'getAttendanceRecords']);

    Route::get('/attendance/student/{student_id}', [AttendanceController::class, 'studentAttendance']);
    Route::get('/attendance/class-summary', [AttendanceController::class, 'classSummary']);

    Route::get('/exam/{exam_schedule_id}/students', [MarkController::class, 'studentsForExam']);
    Route::post('/exam/{exam_schedule_id}/marks', [MarkController::class, 'store']);

    Route::get('/dashboard/teacher', [DashboardController::class, 'teacherDashboard']);



});

Route::middleware(['auth:sanctum', 'role:Student'])->prefix('Student')->group(function () {
    Route::get('/my-fees', [FeeController::class, 'getMyAssignedFees']);
    Route::get('/my-payments', [FeeController::class, 'getMyPaymentHistory']);

    Route::get('/dashboard/student', [DashboardController::class, 'studentDashboard']);
});


Route::get('/marks/student/{student_id}', [MarksReportController::class, 'allExamMarksForStudent']);
Route::get('/student-marks', [MarksReportController::class, 'studentMarksByExam']);
Route::get('/class-marks', [MarksReportController::class, 'classMarksByExam']);
Route::get('/student-total', [MarksReportController::class, 'studentTotalByExam']);


Route::middleware(['auth:sanctum'])->get('/notices/my-role', [NoticeController::class, 'noticesForMyRole']);



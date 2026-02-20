<?php

namespace App\Http\Controllers\API\Student;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\StudentFeeAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    public function getMyAssignedFees()
    {
        $student = Auth::user()->student;

        if (!$student) {
            return response()->json(['message' => 'No student profile found for this user.'], 404);
        }

        $assignments = StudentFeeAssignment::with('feeStructure.feeType')
            ->where('student_id', $student->id)
            ->get();

        return response()->json($assignments);
    }

    public function getMyPaymentHistory()
    {
        $student = Auth::user()->student;

        if (!$student) {
            return response()->json(['message' => 'No student profile found for this user.'], 404);
        }

        $payments = FeePayment::with('studentFeeAssignment.feeStructure.feeType')
            ->where('student_id', $student->id)
            ->orderBy('payment_date', 'desc')
            ->get();

        return response()->json($payments);
    }
}

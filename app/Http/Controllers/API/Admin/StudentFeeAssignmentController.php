<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentFeeAssignmentController extends Controller
{
    public function assignToClass(Request $request)
    {
        $request->validate([
            'fee_structure_id' => 'required|exists:fee_structures,id',
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $feeStructure = FeeStructure::findOrFail($request->fee_structure_id);

        $studentsQuery = Student::where('class_id', $request->class_id);
        if ($request->filled('section_id')) {
            $studentsQuery->where('section_id', $request->section_id);
        }
        $students = $studentsQuery->get();

        DB::beginTransaction();
        try {
            foreach ($students as $student) {
                // Generate a unique invoice number
                $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad(StudentFeeAssignment::count() + 1, 6, '0', STR_PAD_LEFT);

                StudentFeeAssignment::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'fee_structure_id' => $feeStructure->id,
                        'due_date' => $request->due_date,
                    ],
                    [
                        'invoice_number' => $invoiceNumber,
                        'amount_due' => $feeStructure->amount,
                        'notes' => $request->notes,
                        'status' => 'unpaid',
                    ]
                );
            }
            DB::commit();
            return response()->json(['message' => 'Fees assigned successfully to students.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to assign fees.', 'error' => $e->getMessage()], 500);
        }
    }

    public function getStudentFees($student_id)
    {
        $assignments = StudentFeeAssignment::with('feeStructure.feeType')
            ->where('student_id', $student_id)
            ->get();

        return response()->json($assignments);
    }

    public function getFeeStatusByClass(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'status' => 'nullable|in:unpaid,partially_paid,paid,waived',
        ]);

        $query = StudentFeeAssignment::with(['student.user', 'feeStructure.feeType'])
            ->whereHas('student', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
                if ($request->filled('section_id')) {
                    $q->where('section_id', $request->section_id);
                }
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $assignments = $query->paginate(20);

        return response()->json($assignments);
    }
}

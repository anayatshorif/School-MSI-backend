<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\StudentFeeAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FeePaymentController extends Controller
{
    public function recordPayment(Request $request)
    {
        $request->validate([
            'invoice_number' => 'required|exists:student_fee_assignments,invoice_number',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'transaction_id' => 'nullable|string',
        ]);

        $assignment = StudentFeeAssignment::where('invoice_number', $request->invoice_number)->firstOrFail();

        if ($request->amount > ($assignment->amount_due - $assignment->amount_paid)) {
            return response()->json(['message' => 'Payment amount cannot exceed the remaining balance.'], 422);
        }

        DB::beginTransaction();
        try {
            $payment = FeePayment::create([
                'student_fee_assignment_id' => $assignment->id,
                'student_id' => $assignment->student_id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'received_by_user_id' => Auth::id(),
            ]);

            $assignment->amount_paid += $request->amount;
            if ($assignment->amount_paid >= $assignment->amount_due) {
                $assignment->status = 'paid';
            } else {
                $assignment->status = 'partially_paid';
            }
            $assignment->save();

            DB::commit();
            return response()->json(['message' => 'Payment recorded successfully.', 'data' => $payment]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to record payment.', 'error' => $e->getMessage()], 500);
        }
    }

    public function getPaymentHistory($student_id)
    {
        $payments = FeePayment::with('studentFeeAssignment.feeStructure.feeType')
            ->where('student_id', $student_id)
            ->orderBy('payment_date', 'desc')
            ->get();

        return response()->json($payments);
    }
    public function collectionSummary(Request $request)
    {
        $request->validate([
            'type' => 'required|in:daily,monthly,yearly',
            'date' => 'nullable|date', // Optional filter
        ]);

        $type = $request->type;
        $date = $request->date ?? now()->toDateString();

        $query = FeePayment::query();

        switch ($type) {
            case 'daily':
                $query->whereDate('payment_date', $date);
                break;
            case 'monthly':
                $query->whereYear('payment_date', date('Y', strtotime($date)))
                    ->whereMonth('payment_date', date('m', strtotime($date)));
                break;
            case 'yearly':
                $query->whereYear('payment_date', date('Y', strtotime($date)));
                break;
        }

        $total = $query->sum('amount');
        $count = $query->count();

        return response()->json([
            'summary_type' => $type,
            'date_basis' => $date,
            'total_collections' => $total,
            'total_transactions' => $count,
        ]);
    }
}

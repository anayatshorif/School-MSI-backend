<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_fee_assignment_id',
        'student_id',
        'amount',
        'payment_date',
        'payment_method',
        'transaction_id',
        'received_by_user_id',
    ];

    public function studentFeeAssignment()
    {
        return $this->belongsTo(StudentFeeAssignment::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'class_id',
        'section_id',
        'marked_by_teacher_id',
        'attendance_date',
        'status',
        'remarks',
    ];

    public function student() {
        return $this->belongsTo(Student::class);
    }

    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function section() {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function teacher() {
        return $this->belongsTo(Teacher::class, 'marked_by_teacher_id');
    }
}

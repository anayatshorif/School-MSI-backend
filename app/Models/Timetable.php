<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{   protected $fillable = [
    'class_id',
    'section_id',
    'subject_id',
    'teacher_id',
    'day_of_week',
    'start_time',
    'end_time',
];

    public function class(){
        return $this->belongsTo(ClassModel::class);
    }
    public function section(){
        return $this->belongsTo(Section::class);
    }
    public function subject(){
        return $this->belongsTo(Subject::class);
    }
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }


}


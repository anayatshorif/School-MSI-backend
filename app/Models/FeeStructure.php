<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    protected $fillable = ['fee_type_id', 'class_id', 'section_id', 'amount'];

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function class()
    {
        return $this->belongsTo(ClassModel::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoticeTargetClass extends Model
{
    protected $fillable = ['notice_id', 'class_id'];
    public $timestamps = false;

    public function notice()
    {
        return $this->belongsTo(Notice::class);
    }
}

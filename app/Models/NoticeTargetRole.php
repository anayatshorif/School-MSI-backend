<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoticeTargetRole extends Model
{
    protected $fillable = ['notice_id', 'role_name'];
    public $timestamps = false;

    public function notice()
    {
        return $this->belongsTo(Notice::class);
    }
}

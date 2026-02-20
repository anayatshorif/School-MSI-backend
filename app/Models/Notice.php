<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class Notice extends Model
{
    protected $fillable = [
        'title', 'decryption', 'created_by', 'published_date', 'expiry_date', 'is_published'
    ];

    public function roles()
    {
        return $this->hasMany(NoticeTargetRole::class);
    }

    public function classes()
    {
        return $this->hasMany(NoticeTargetClass::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function targetRoles()
    {
        return $this->belongsToMany(Role::class, 'notice_target_roles', 'notice_id', 'role_name', 'id', 'name');
    }

    public function targetClasses()
    {
        return $this->belongsToMany(ClassModel::class, 'notice_target_classes', 'notice_id', 'class_id');
    }
}

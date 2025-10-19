<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavedProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'project_id',
        'saved_at',
    ];

    public $timestamps = false; // إذا عندك فقط saved_at (مش created_at/updated_at)

    // المشروع المحفوظ يتبع طالب
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    // المشروع المحفوظ يتبع مشروع
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}

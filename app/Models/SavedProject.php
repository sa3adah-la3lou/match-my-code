<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavedProject extends Model
{
    use HasFactory;

    protected $table = 'saved_projects'; // اختياري، للوضوح

    protected $fillable = [
        'student_id',
        'project_id',
        'saved_at',
    ];

    public $timestamps = false; // عندك saved_at فقط

    protected $casts = [
        'saved_at' => 'datetime', // يسهل التعامل مع التاريخ
    ];

    // علاقات
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // سكوب لطالب معيّن (مفيد للاستعلامات)
    public function scopeForStudent($query, int $studentId)
    {
        return $query->where('student_id', $studentId);
    }
}

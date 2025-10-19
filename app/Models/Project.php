<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'req_id',
        'title',
        'description',
        'duration',
        'features',
        'rationale'
    ];

    protected $casts = [
        'features' => 'array', // يخلي features ينعرض كمصفوفة بدل JSON
    ];

    // المشروع تابع لطلب اقتراح
    public function request()
    {
        return $this->belongsTo(SuggestionRequest::class, 'req_id');
    }

    // المشاريع اللي حفظها الطلاب (جدول SavedProject)
    public function savedBy()
    {
        return $this->hasMany(SavedProject::class, 'project_id');
    }

    // للوصول مباشرةً للطلاب اللي حفظوا هذا المشروع (علاقة Many-to-Many عبر SavedProject)
    public function students()
    {
        return $this->belongsToMany(Student::class, 'saved_projects', 'project_id', 'student_id')
                    ->withTimestamps();
    }
}

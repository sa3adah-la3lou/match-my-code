<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // مهم لحتى يشتغل مع Auth
use Illuminate\Notifications\Notifiable;

class Student extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'available_time',
    ];

    // حتى ما يصير خربطة مع كلمة السر
    protected $hidden = [
        'password_hash',
    ];

    // ==== العلاقات ====

    // علاقة مع اختبارات الشخصية
    public function personalityTests()
    {
        return $this->hasMany(PersonalityTest::class, 'student_id');
    }

    // علاقة مع نتائج الشخصية
    public function scores()
    {
        return $this->hasMany(PersonalityScore::class, 'student_id');
    }

    // علاقة مع طلبات الاقتراح
    public function suggestionRequests()
    {
        return $this->hasMany(SuggestionRequest::class, 'student_id');
    }

    // علاقة مع المشاريع المحفوظة
    public function savedProjects()
    {
        return $this->hasMany(SavedProject::class, 'student_id');
    }

    // علاقة مع المشاريع نفسها (عبر الطلبات غالباً)
    public function projects()
    {
        return $this->hasMany(Project::class, 'student_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuggestionRequest extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'test_id', 'skills', 'duration'];

    protected $casts = [
        'skills' => 'array',
    ];

    public $timestamps = false;
    
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function test()
    {
        return $this->belongsTo(PersonalityTest::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class, 'req_id');
    }

    public function apiLogs()
    {
        return $this->hasMany(OpenAIRequestLog::class, 'req_id');
    }
}

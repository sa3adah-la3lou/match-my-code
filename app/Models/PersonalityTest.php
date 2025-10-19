<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonalityTest extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'started_at', 'completed_at'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function scores()
    {
        return $this->hasMany(PersonalityScore::class);
    }

    public function suggestionRequests()
    {
        return $this->hasMany(SuggestionRequest::class);
    }
}

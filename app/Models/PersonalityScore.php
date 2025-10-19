<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonalityScore extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'test_id', 'trait_code', 'percentage'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function test()
    {
        return $this->belongsTo(PersonalityTest::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    protected $fillable = ['test_id', 'text', 'order_index'];

    public function test()
    {
        return $this->belongsTo(PersonalityTest::class);
    }

    public function options()
    {
        return $this->hasMany(OptionChoice::class);
    }
}

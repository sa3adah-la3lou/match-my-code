<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingSample extends Model
{
    protected $casts = ['feature_vector' => 'array'];

    protected $fillable = ['label', 'feature_vector'];
}

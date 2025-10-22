<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptionChoice extends Model
{
    use HasFactory;

    protected $fillable = ['question_id', 'option_text', 'weights', 'order_index', 'is_selected', 'feature_vector'];

    protected $casts = [
        'weights' => 'array',
        'is_selected' => 'boolean',
        'feature_vector' => 'array',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}

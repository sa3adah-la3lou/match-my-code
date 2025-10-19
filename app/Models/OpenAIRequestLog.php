<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpenAIRequestLog extends Model
{
    use HasFactory;

    protected $fillable = ['req_id', 'status', 'tokens_used', 'latency_ms'];

    public function request()
    {
        return $this->belongsTo(SuggestionRequest::class, 'req_id');
    }
}

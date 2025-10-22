<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpenAIRequestLog extends Model
{
    protected $table = 'openai_request_logs';

    public $timestamps = false; // عندك created_at فقط

    protected $fillable = ['req_id', 'status', 'tokens_used', 'latency_ms'];
}

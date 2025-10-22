<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpenAIRequestLog extends Model
{
    protected $table = 'openai_request_logs';
    public $timestamps = false; // عندك created_at فقط (غير مُدار تلقائياً)

    protected $fillable = ['req_id', 'status', 'tokens_used', 'latency_ms', 'created_at'];

    protected $casts = [
        'created_at' => 'datetime',
        'tokens_used' => 'integer',
        'latency_ms'  => 'integer',
    ];

    // (اختياري) سكوب فترة زمنية:
    public function scopeBetween($q, $from, $to)
    {
        return $q->whereBetween('created_at', [$from, $to]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\OpenAIRequestLog;
use App\Models\SuggestionRequest;
use Illuminate\Http\Request;

class ProjectAIController extends Controller
{
    public function random(Request $request)
    {
        $traits = ['ANL', 'IMP', 'EXP', 'CRE', 'ORG', 'COL', 'ARC'];
        $weights = array_fill_keys($traits, round(100 / count($traits), 2));
        $hint = (string) $request->query('hint', '');

        $req = SuggestionRequest::create([
            'hint' => $hint,
            'traits' => json_encode($traits, JSON_UNESCAPED_UNICODE),
            'weights' => json_encode($weights, JSON_UNESCAPED_UNICODE),
            'duration' => 30,
            // ... أي أعمدة أخرى مطلوبة عندك
        ]);

        // 2) توليد المشروع
        $project = app(\App\Services\ProjectIdeas\Generator::class)->generate([
            'traits' => $traits,
            'weights' => $weights,
            'duration_days' => 30,
            'hint' => $hint,
        ]);

        // 3) قراءة الميتاداتا (status/tokens/latency)
        $meta = $project['_meta'] ?? ['status' => 'ERR', 'tokens_used' => null, 'latency_ms' => null];

        // عدّلي حالة السجل: لو المصدر mock اعتبريها ERR
        $status = ($project['_source'] ?? 'mock') === 'mock' ? 'ERR' : ($meta['status'] ?? 'ERR');

        // 4) التخزين بالقيم الحقيقية
        OpenAIRequestLog::create([
            'req_id' => $req->id,                        // ⬅️ req_id فعلي
            'status' => $status,                         // 'OK' أو 'ERR'
            'tokens_used' => $meta['tokens_used'] ?? null,    // من usage
            'latency_ms' => $meta['latency_ms'] ?? null,    // زمن الاستجابة
        ]);

        // 5) العرض
        return view('projects.generated', [
            'project' => $project,
            'warn' => $project['_source'] === 'mock'
                        ? 'تم عرض مقترح افتراضي (Mock). فعّل OpenRouter من .env'
                        : null,
        ]);
    }
}

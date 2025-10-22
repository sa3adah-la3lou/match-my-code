<?php

namespace App\Services\ProjectIdeas\Providers;

use App\Services\ProjectIdeas\Provider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterProvider implements Provider
{
    public function complete(string $prompt): array
    {
        $t0 = microtime(true);

        $key = config('ai.openrouter.api_key');
        $base = rtrim(config('ai.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $model = config('ai.openrouter.model', 'openai/gpt-4o-mini');

        if (empty($key)) {
            return ['text' => null, 'status' => 'ERR', 'tokens_used' => null, 'latency_ms' => 0];
        }

        try {
            $resp = Http::withHeaders([
                'Authorization' => 'Bearer '.$key,
                'Accept' => 'application/json',
                // بعض المزودين يتحسس للاسمين، فبنرسل الاثنين:
                'Referer' => config('ai.openrouter.referer', config('app.url') ?: 'http://localhost'),
                'HTTP-Referer' => config('ai.openrouter.referer', config('app.url') ?: 'http://localhost'),
                'X-Title' => config('ai.openrouter.title', config('app.name', 'MatchMyCode')),
            ])
                // جرّبي 60–90 ثانية لأن بعض موديلات free بطيئة
                ->timeout(90)->connectTimeout(15)
                // أعِد المحاولة مرّتين مع backoff (ولا ترمِ استثناء)
                ->retry(2, 800, throw: false)
                // أجبر IPv4 أحيانًا على ويندوز يحل المشكلة
                ->withOptions([
                    'http_errors' => false,
                    'force_ip_resolve' => 'v4',
                    // يقلل مشاكل انتظار "Expect: 100-continue"
                    'headers' => ['Expect' => ''],
                ])
                ->post($base.'/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'أجب فقط بصيغة JSON بلا أي نص خارجي.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => (float) config('ai.gen.temperature', 0.4),
                    'top_p' => (float) config('ai.gen.top_p', 0.9),
                    // لتقليل زمن التوليد جرّبي تخفيض max_tokens مؤقتًا
                    'max_tokens' => (int) config('ai.gen.max_tokens', 600),
                ]);
        } catch (ConnectionException $e) {
            $lat = (int) round((microtime(true) - $t0) * 1000);
            Log::warning('[OpenRouter] Timeout/ConnectionException', ['msg' => $e->getMessage()]);

            return ['text' => null, 'status' => 'ERR', 'tokens_used' => null, 'latency_ms' => $lat];
        }

        $latency = (int) round((microtime(true) - $t0) * 1000);

        $ctypeOk = str_contains(strtolower($resp->header('content-type') ?? ''), 'application/json');
        if (! $ctypeOk || $resp->failed()) {
            Log::warning('[OpenRouter] Non-JSON or failed', [
                'status' => $resp->status(),
                'ctype' => $resp->header('content-type'),
                'body_len' => strlen($resp->body() ?? ''),
            ]);

            return ['text' => null, 'status' => 'ERR', 'tokens_used' => null, 'latency_ms' => $latency];
        }

        $body = $resp->json();
        $text = data_get($body, 'choices.0.message.content');
        $tokens = data_get($body, 'usage.total_tokens')
            ?? ((data_get($body, 'usage.input_tokens') ?? 0) + (data_get($body, 'usage.output_tokens') ?? 0))
            ?? null;

        return [
            'text' => $text,
            'status' => $text ? 'OK' : 'ERR',
            'tokens_used' => is_numeric($tokens) ? (int) $tokens : null,
            'latency_ms' => $latency,
        ];
    }

    public function name(): string
    {
        return 'openrouter';
    }
}

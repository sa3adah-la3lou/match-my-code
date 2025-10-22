<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;

class OpenRouterClient
{
    protected string $apiKey;

    protected string $base;

    protected string $model;

    protected float $temperature;

    protected int $maxTokens;

    protected float $topP;

    public function __construct()
    {
        $this->apiKey = (string) config('ai.openrouter.api_key', env('OPENROUTER_API_KEY'));
        $this->base = rtrim((string) config('ai.openrouter.base_url', env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1')), '/');
        $this->model = (string) config('ai.openrouter.model', env('OPENROUTER_MODEL', 'meta-llama/llama-3.1-8b-instruct:free'));
        $this->temperature = (float) config('ai.gen.temperature', 0.4);
        $this->maxTokens = (int) config('ai.gen.max_tokens', 800);
        $this->topP = (float) config('ai.gen.top_p', 0.9);
    }

    public function isReady(): bool
    {
        return ! empty($this->apiKey);
    }

    /**
     * @return array{ok:bool,content:?string,error:?string,tokens:?int,latency_ms:?int}
     */
    public function complete(string $prompt, ?string $system = null): array
    {
        if (! $this->isReady()) {
            return ['ok' => false, 'content' => null, 'error' => 'missing_api_key', 'tokens' => null, 'latency_ms' => null];
        }

        $models = array_values(array_unique(array_filter([
            $this->model,
            ...(array) config('ai.openrouter.fallback_models', [
                'google/gemma-2-9b-it:free',
                'mistralai/mistral-7b-instruct:free',
            ]),
        ])));

        $lastErr = null;
        $tStart = microtime(true);

        foreach ($models as $idx => $model) {
            if ($idx > 0) {
                usleep(200_000 * $idx); // backoff: 0.2s, 0.4s, ...
            }

            try {
                $withOptions = ['http_errors' => false];
                $verify = config('ai.openrouter.verify', true);
                if ($verify === false || $verify === 'false') {
                    $withOptions['verify'] = false;
                } elseif (is_string($verify) && $verify !== '1') {
                    $withOptions['verify'] = $verify; // مسار شهادة إن لزم
                }

                $resp = Http::withHeaders([
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Accept' => 'application/json',
                    'Referer' => config('ai.openrouter.referer', config('app.url') ?: 'http://localhost'),
                    'X-Title' => config('ai.openrouter.title', config('app.name', 'MatchMyCode')),
                ])
                    ->timeout(35)->connectTimeout(12)
                    ->withOptions($withOptions)
                    ->post($this->base.'/chat/completions', [
                        'model' => $model,
                        'messages' => array_values(array_filter([
                            $system ? ['role' => 'system', 'content' => $system] : null,
                            ['role' => 'user', 'content' => $prompt],
                        ])),
                        'temperature' => $this->temperature,
                        'top_p' => $this->topP,
                        'max_tokens' => $this->maxTokens,

                        // ✅ محاولة فرض JSON حقيقي من المصدر
                        'response_format' => ['type' => 'json_object'],
                    ]);

                $lat = (int) round((microtime(true) - $tStart) * 1000);

                $ctypeOk = str_contains(strtolower($resp->header('content-type') ?? ''), 'application/json');
                if (! $ctypeOk) {
                    \Log::warning('OpenRouter non-JSON response', ['model' => $model, 'status' => $resp->status()]);
                    $lastErr = 'non_json';

                    continue;
                }

                if ($resp->failed()) {
                    $status = $resp->status();
                    $body = $resp->body();
                    \Log::warning('OpenRouter HTTP failed', ['model' => $model, 'status' => $status, 'body' => $body]);

                    // 429 أو مزوّد مشغول → جرّب موديل آخر
                    if ($status === 429 || str_contains($body, 'rate-limited') || str_contains($body, 'temporarily')) {
                        $lastErr = 'http_429';

                        continue;
                    }

                    $lastErr = 'http_'.$status;

                    continue;
                }

                $body = $resp->json();
                $text = data_get($body, 'choices.0.message.content');
                $tokens = data_get($body, 'usage.total_tokens')
                    ?? ((int) data_get($body, 'usage.input_tokens', 0) + (int) data_get($body, 'usage.output_tokens', 0));

                if (! is_string($text) || trim($text) === '') {
                    \Log::info('OpenRouter empty content', ['model' => $model, 'body' => $body]);
                    $lastErr = 'empty_content';

                    continue;
                }

                return [
                    'ok' => true,
                    'content' => $text,
                    'error' => null,
                    'tokens' => is_numeric($tokens) ? (int) $tokens : null,
                    'latency_ms' => $lat,
                ];
            } catch (\Throwable $e) {
                $lastErr = 'exception:'.$e->getMessage();
                \Log::error('OpenRouter exception', ['model' => $model, 'e' => $e->getMessage()]);

                continue;
            }
        }

        $latTotal = (int) round((microtime(true) - $tStart) * 1000);

        return ['ok' => false, 'content' => null, 'error' => $lastErr ?: 'unknown', 'tokens' => null, 'latency_ms' => $latTotal];
    }
}

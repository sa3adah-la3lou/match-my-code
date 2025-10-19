<?php

namespace App\Services\AI;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class OpenRouterClient
{
    protected Client $http;
    protected string $baseUrl;
    protected ?string $apiKey;
    protected string $model;
    protected int $maxTokens;
    protected float $temperature;
    protected float $topP;
    protected ?string $referer;
    protected ?string $title;

    public function __construct()
    {
        $cfg = config('ai.openrouter');
        $gen = config('ai.gen');

        $this->baseUrl    = rtrim((string)($cfg['base_url'] ?? 'https://openrouter.ai/api/v1'), '/');
        $this->apiKey     = $cfg['api_key'] ?? null;
        $this->model      = (string)($cfg['model'] ?? 'openai/gpt-oss-120b:free');
        $this->referer    = $cfg['referer'] ?? config('app.url', 'http://localhost');
        $this->title      = $cfg['title']   ?? config('app.name', 'MatchMyCode');

        $this->maxTokens  = (int)($gen['max_tokens']  ?? 800);
        $this->temperature= (float)($gen['temperature'] ?? 0.8);
        $this->topP       = (float)($gen['top_p'] ?? 0.9);

        $this->http = new Client([
            'base_uri'       => $this->baseUrl,
            'timeout'        => 60,
            'allow_redirects'=> true,
        ]);
    }

    public function isReady(): bool
    {
        return !empty($this->apiKey);
    }

    protected function defaultHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'HTTP-Referer'  => $this->referer ?? 'http://localhost',
            'X-Title'       => $this->title   ?? 'MatchMyCode',
        ];
    }

    /**
     * نمط "نص واحد" (زي اللي شغّال عندك):
     * يرسل system + user ضمن messages أو prompt موحّد (حسب الـ endpoint).
     * يرجّع فقط النص.
     */
    public function complete(string $prompt, ?string $system = null): array
    {
        if (!$this->isReady()) {
            return ['ok'=>false, 'content'=>null, 'raw'=>null, 'error'=>'Missing OPENROUTER_API_KEY'];
        }

        // 1) جرّب /chat/completions
        $payload = [
            'model'       => $this->model,
            'messages'    => array_values(array_filter([
                $system ? ['role'=>'system', 'content'=>$system] : null,
                ['role'=>'user', 'content'=>$prompt],
            ])),
            'temperature' => $this->temperature,
            'top_p'       => $this->topP,
            'max_tokens'  => $this->maxTokens,
            // بعض النماذج المجانية لا تلتزم response_format، نخليه معلّق حاليًا
            // 'response_format' => ['type'=>'json_object'],
        ];

        $r = $this->postJson('/chat/completions', $payload);
        if ($r['ok'] && is_string($r['content']) && $r['content'] !== '') {
            return $r;
        }

        // 2) جرّب /responses (مسار جديد لدى OpenRouter، أكثر تسامحًا أحيانًا)
        // https://openrouter.ai/docs/api-reference#responses
        $payload2 = [
            'model'       => $this->model,
            'input'       => [
                ['role'=>'system', 'content'=>$system ?: 'You are a helpful assistant.'],
                ['role'=>'user',   'content'=>$prompt],
            ],
            'temperature' => $this->temperature,
            'top_p'       => $this->topP,
            'max_output_tokens' => $this->maxTokens,
        ];
        $r2 = $this->postJson('/responses', $payload2, true);
        return $r2;
    }

    /**
     * استدعاء عام مع لوجينغ واضح (status + body النصّي).
     * إذا ما قدر يلاقي content، يحاول قراءته من أماكن متعددة.
     */
    protected function postJson(string $path, array $json, bool $responsesEndpoint = false): array
    {
        try {
            // 1) ابنِ URL كاملًا مع ضمان /api/v1 دائمًا
            $base = rtrim($this->baseUrl, '/');
            // لو الbase ما فيه /api/… ألحِق /api/v1
            if (stripos($base, '/api/') === false) {
                $base .= '/api/v1';
            }
            $path = ltrim($path, '/');
            $url  = $base . '/' . $path;

            $res = $this->http->post($url, [
                'headers'     => $this->defaultHeaders(),
                'json'        => $json,
                'http_errors' => false,
                'timeout'     => 60,
            ]);

            $status = $res->getStatusCode();
            $body   = (string) $res->getBody();
            $ctype  = $res->getHeaderLine('Content-Type');

            // 2) لو مو JSON بالمحتوى → اعتبره فشل وسجّل الـ body النصّي (HTML…)
            $looksJson = str_contains(strtolower($ctype), 'application/json')
                    || str_starts_with(ltrim($body), '{')
                    || str_starts_with(ltrim($body), '[');

            if ($status < 200 || $status >= 300 || !$looksJson) {
                \Log::warning('[OpenRouter] Non-JSON or bad HTTP', [
                    'status'    => $status,
                    'content_type' => $ctype,
                    'body_text' => mb_substr($body, 0, 2000),
                    'url'       => $url,
                ]);
                return ['ok'=>false, 'content'=>null, 'raw'=>$body, 'error'=>'non_json_response'];
            }

            $parsed  = json_decode($body, true);
            $content = null;

            if (!$responsesEndpoint) {
                // /chat/completions
                $content = $parsed['choices'][0]['message']['content'] ?? $parsed['choices'][0]['text'] ?? null;
            } else {
                // /responses
                $content = $parsed['output_text'] ?? ($parsed['response']['output_text'] ?? null);
                if (!$content && !empty($parsed['outputs'][0]['content'][0]['text'])) {
                    $content = $parsed['outputs'][0]['content'][0]['text'];
                }
            }

            if (!is_string($content) || $content === '') {
                \Log::warning('[OpenRouter] Empty content', [
                    'status' => $status, 'json' => $parsed, 'url' => $url
                ]);
                return ['ok'=>false, 'content'=>null, 'raw'=>$parsed, 'error'=>'empty_content'];
            }

            return ['ok'=>true, 'content'=>$content, 'raw'=>$parsed, 'error'=>null];

        } catch (\Throwable $e) {
            \Log::error('[OpenRouter] request_failed: '.$e->getMessage(), [
                'exception' => get_class($e), 'path' => $path
            ]);
            return ['ok'=>false, 'content'=>null, 'raw'=>null, 'error'=>$e->getMessage()];
        }
    }


    /**
     * إذا حبيت ترجع لأسلوب system + user (القديم)
     */
    public function jsonChat(string $system, string $user): array
    {
        return $this->complete($user, $system);
    }
}

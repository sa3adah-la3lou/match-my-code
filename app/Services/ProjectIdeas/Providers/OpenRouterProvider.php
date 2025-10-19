<?php

namespace App\Services\ProjectIdeas\Providers;

use App\Services\ProjectIdeas\Provider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterProvider implements Provider
{
    public function name(): string { return 'openrouter'; }

    public function complete(string $prompt): ?string
    {
        try {
            $resp = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openrouter.key', env('OPENROUTER_API_KEY')),
                'HTTP-Referer'  => config('app.url'),
                'X-Title'       => config('app.name'),
            ])->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => 'openai/gpt-4o-mini', // أو أي موديل مدعوم
                'messages' => [
                    ['role' => 'system', 'content' => 'أعد إجابة واحدة بصيغة JSON فقط دون أي نص زائد.'],
                    ['role' => 'user',   'content' => $prompt],
                ],
                'temperature' => 0.9,
            ]);

            if (!$resp->ok()) {
                Log::warning('OpenRouter API error', ['status' => $resp->status(), 'body' => $resp->body()]);
                return null;
            }

            $data = $resp->json();
            $text = $data['choices'][0]['message']['content'] ?? null;

            if (is_string($text)) {
                // قصّ أي backticks محتملة
                $text = trim($text);
                $text = preg_replace('/^```json\s*/i', '', $text);
                $text = preg_replace('/^```\s*/', '', $text);
                $text = preg_replace('/```$/', '', $text);
                $text = trim($text);

                // تحقّق سريع أنه JSON
                json_decode($text, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $text; // JSON صالح فقط
                }
            }

            Log::warning('OpenRouter returned non-JSON content');
            return null;
        } catch (\Throwable $e) {
            Log::error('OpenRouter exception: ' . $e->getMessage());
            return null;
        }
    }
}

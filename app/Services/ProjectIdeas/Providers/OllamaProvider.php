<?php

namespace App\Services\ProjectIdeas\Providers;

use App\Services\ProjectIdeas\Provider;
use Illuminate\Support\Facades\Http;

class OllamaProvider implements Provider
{
    public function __construct(
        private string $baseUrl = 'http://127.0.0.1:11434',
        private string $model = 'llama3',
        private float $temperature = 0.7,
        private float $topP = 0.9,
        private int $maxTokens = 800, // تقابل num_predict
    ) {}

    public function name(): string
    {
        return 'ollama';
    }

    public function complete(string $prompt): ?string
    {
        // نستخدم /api/generate (أسهل) + نطلب JSON صارم
        $resp = Http::timeout(60)->post(rtrim($this->baseUrl, '/').'/api/generate', [
            'model' => $this->model,
            'prompt' => $prompt,
            'stream' => false,
            'format' => 'json', // 👈 اطلب JSON فقط (مدعومة في Ollama)
            'options' => [
                'temperature' => $this->temperature,
                'top_p' => $this->topP,
                'num_predict' => $this->maxTokens, // حد أقصى للتوكنات الناتجة
            ],
        ]);

        if (! $resp->ok()) {
            // بإمكانك تسجيل status/body للتشخيص
            return null;
        }

        // استجابة /api/generate ترجع { response: "...", done: true, ... }
        $txt = $resp->json('response', '');

        return is_string($txt) ? $txt : null;
    }
}

<?php

namespace App\Services\ProjectIdeas;

interface Provider
{
    /** اسم المزوّد (openrouter | mock ...) */
    public function name(): string;

    /**
     * تنفيذ إكمال نصي وإرجاع بيانات الاستجابة.
     *
     * @return array{
     *   text: ?string,
     *   status: 'OK'|'ERR',
     *   tokens_used: ?int,
     *   latency_ms: int
     * }
     */
    public function complete(string $prompt): array;
}

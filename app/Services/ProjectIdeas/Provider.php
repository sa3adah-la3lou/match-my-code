<?php

namespace App\Services\ProjectIdeas;

interface Provider
{
    /** اسم المزوّد (openrouter | mock ...) */
    public function name(): string;

    /** يعيد النص الخام من النموذج */
    public function complete(string $prompt): ?string;
}

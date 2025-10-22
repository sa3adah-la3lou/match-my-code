<?php

namespace App\Providers;

use App\Services\ProjectIdeas\Generator;
use App\Services\ProjectIdeas\Provider;
use App\Services\ProjectIdeas\Providers\MockProvider;
use App\Services\ProjectIdeas\Providers\OllamaProvider;
use App\Services\ProjectIdeas\Providers\OpenRouterProvider;
use Illuminate\Support\ServiceProvider;

class ProjectIdeasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Provider::class, function () {
            $driver = config('project_ai.provider', 'mock');

            return match ($driver) {
                'openrouter' => new OpenRouterProvider,
                'ollama' => new OllamaProvider(
                    rtrim(config('ai.ollama.base_url'), '/'),
                    config('ai.ollama.model', 'llama3'),
                    (float) config('ai.temperature', 0.7),
                    (float) config('ai.top_p', 0.9),
                    (int) config('ai.max_tokens', 800),
                ),
                default => new MockProvider,
            };
        });

        $this->app->singleton(Generator::class, function ($app) {
            return new Generator($app->make(Provider::class));
        });
    }

    public function boot(): void {}
}

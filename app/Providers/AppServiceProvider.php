<?php

namespace App\Providers;

use App\Services\ProjectIdeas\Provider;
use App\Services\ProjectIdeas\Providers\OpenRouterProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $provider = env('AI_PROVIDER', 'openrouter');

        if ($provider === 'openrouter') {
            $this->app->bind(Provider::class, OpenRouterProvider::class);
        } else {
            // Fallback بسيط (mock)
            $this->app->bind(Provider::class, function () {
                return new class implements Provider
                {
                    public function name(): string
                    {
                        return 'mock';
                    }

                    public function complete(string $prompt): array
                    {
                        return [
                            'text' => null,
                            'status' => 'ERR',
                            'tokens_used' => null,
                            'latency_ms' => 0,
                        ];
                    }
                };
            });

        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrapFive();
    }
}

<?php

namespace App\Providers;

use App\Ai\Agents\BasicAgent;
use App\Ai\Providers\AiProviderInterface;
use App\Ai\Providers\LlamaCppProvider;
use App\Ai\ToolRegistry;
use App\Ai\Tools\CalculatorTool;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AI provider abstraction backed by llama.cpp `llama-server`.
        $this->app->singleton(AiProviderInterface::class, function ($app) {
            $config = Config::get('ai.llama_cpp', []);

            return new LlamaCppProvider($config);
        });

        // Tool registry with Phase 2 safe tools.
        $this->app->singleton(ToolRegistry::class, function ($app) {
            $registry = new ToolRegistry;
            $registry->register(new CalculatorTool);

            return $registry;
        });

        // General-purpose agent with bounded execution loop.
        $this->app->singleton(BasicAgent::class, function ($app) {
            $config = Config::get('ai.agent', []);

            return new BasicAgent(
                $app->make(AiProviderInterface::class),
                $app->make(ToolRegistry::class),
                (int) ($config['max_steps'] ?? 10),
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * Note: the /sanctum/csrf-cookie route is registered automatically by
     * Sanctum's service provider (v4+); no explicit Sanctum::routes() needed.
     */
    public function boot(): void
    {
        //
    }
}
